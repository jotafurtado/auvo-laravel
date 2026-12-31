<?php

namespace Jcf\Auvo\Http;

use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Utils;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Traits\Macroable;
use Jcf\Auvo\Auth\AuthManager;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Exceptions\NotFoundException;
use Jcf\Auvo\Http\Middleware\Authenticate;
use Jcf\Auvo\Http\Middleware\LogRequests;
use Jcf\Auvo\Http\Middleware\Throttle;
use Throwable;

class Client
{
    use Concerns\ProvidesResources, Macroable;

    /**
     * Handler único do cliente: mantém a conexão aberta entre requisições
     * e permite que as páginas em paralelo compartilhem o mesmo curl_multi.
     *
     * @var callable
     */
    protected $handler;

    protected Authenticate $authenticate;

    public function __construct(
        protected AuthManager $authManager,
        protected string $baseUri,
        protected int $timeout = 30,
        protected int $connectTimeout = 5,
        protected RetryPolicy $retryPolicy = new RetryPolicy,
        protected int $concurrency = 4,
        protected ?Throttle $throttle = null,
        protected bool $logRequests = false,
    ) {
        $this->handler = Utils::chooseHandler();
        $this->authenticate = new Authenticate($authManager);
    }

    /**
     * Obtém o gerenciador de autenticação.
     */
    public function getAuthManager(): AuthManager
    {
        return $this->authManager;
    }

    /**
     * Cliente HTTP do Laravel já autenticado, para chamadas fora dos query builders.
     *
     * Respostas de erro lançam a `RequestException` do Laravel.
     */
    public function getHttpClient(): PendingRequest
    {
        return $this->newRequest()->throw();
    }

    /**
     * Quantas páginas são buscadas ao mesmo tempo nas leituras completas.
     */
    public function concurrency(): int
    {
        return max(1, $this->concurrency);
    }

    /**
     * Executa uma leitura.
     *
     * @param  array<string, mixed>  $query
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function get(string $uri, array $query = []): array
    {
        return $this->parse(
            $this->connect(fn (): mixed => $this->newRequest()->get($uri, $query)),
            'GET',
            $uri,
        );
    }

    /**
     * Executa várias leituras ao mesmo tempo e devolve os resultados na ordem pedida.
     *
     * Uma leitura sem resultado (HTTP 404) volta como `null`.
     *
     * @param  list<array{string, array<string, mixed>}>  $requests  Pares de URI e query string
     * @return list<array<array-key, mixed>|null>
     *
     * @throws AuvoException
     */
    public function getMany(array $requests): array
    {
        if (count($requests) === 1) {
            return [$this->nullWhenNotFound(fn (): array => $this->get(...$requests[0]))];
        }

        // Autentica antes de abrir as conexões, para que só haja um login.
        $this->authManager->getAccessToken();

        $promises = array_map(function (array $request): PromiseInterface {
            /** @var PromiseInterface $promise */
            $promise = $this->newRequest()->async()->get(...$request);

            // A partir do Laravel 12, a promessa só dispara quando é construída.
            return method_exists($promise, 'buildPromise') ? $promise->buildPromise() : $promise;
        }, $requests);

        return array_map(
            fn (PromiseInterface $promise, array $request): ?array => $this->nullWhenNotFound(
                fn (): array => $this->parse($this->connect(fn (): mixed => $promise->wait()), 'GET', $request[0]),
            ),
            $promises,
            $requests,
        );
    }

    /**
     * Executa uma escrita. Nunca é repetida automaticamente.
     *
     * @param  'POST'|'PUT'|'PATCH'|'DELETE'  $method
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function send(string $method, string $uri, array $data = []): array
    {
        return $this->parse(
            $this->connect(fn (): mixed => match ($method) {
                'POST' => $this->newRequest()->post($uri, $data),
                'PUT' => $this->newRequest()->put($uri, $data),
                'PATCH' => $this->newRequest()->patch($uri, $data),
                'DELETE' => $this->newRequest()->delete($uri, $data),
            }),
            $method,
            $uri,
        );
    }

    protected function newRequest(): PendingRequest
    {
        // O primeiro middleware é o mais externo: a repetição refaz a autenticação e a contagem.
        $middleware = array_filter([
            $this->retryPolicy->middleware(),
            $this->authenticate,
            $this->throttle,
            $this->logRequests ? new LogRequests : null,
        ]);

        $request = Http::baseUrl($this->baseUri)
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->acceptJson()
            ->asJson()
            ->setHandler($this->handler);

        foreach ($middleware as $item) {
            $request->withMiddleware($item);
        }

        return $request;
    }

    /**
     * @param  callable(): mixed  $callback
     *
     * @throws AuvoException
     */
    protected function connect(callable $callback): Response
    {
        try {
            $result = $callback();
        } catch (HttpConnectionException $exception) {
            $result = $exception;
        }

        if ($result instanceof Response) {
            return $result;
        }

        // Em modo assíncrono, o Laravel devolve a exceção em vez de lançá-la.
        if ($result instanceof HttpConnectionException) {
            throw new ConnectionException("Não foi possível conectar à API Auvo: {$result->getMessage()}", 0, $result);
        }

        throw $result instanceof Throwable
            ? $result
            : new AuvoException('Resposta inesperada do cliente HTTP.');
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    protected function parse(Response $response, string $method, string $uri): array
    {
        if ($response->failed()) {
            throw AuvoException::fromResponse($response, $method, $uri);
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    /**
     * @param  callable(): array<array-key, mixed>  $callback
     * @return array<array-key, mixed>|null
     */
    protected function nullWhenNotFound(callable $callback): ?array
    {
        try {
            return $callback();
        } catch (NotFoundException) {
            return null;
        }
    }
}
