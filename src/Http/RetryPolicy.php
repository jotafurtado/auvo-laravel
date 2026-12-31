<?php

namespace Jcf\Auvo\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Decide o que pode ser repetido e quanto esperar.
 *
 * Escrita nunca é repetida: um POST que expirou pode ter criado a tarefa,
 * e repetir duplicaria a ordem de serviço.
 */
final class RetryPolicy
{
    /**
     * @param  int  $attempts  Total de tentativas, contando a primeira
     * @param  int  $delay  Espera base em milissegundos, dobrada a cada tentativa
     * @param  int  $rateLimitWait  Espera em segundos após o limite da API. Zero não espera nem repete
     */
    public function __construct(
        public readonly int $attempts = 3,
        public readonly int $delay = 250,
        public readonly int $rateLimitWait = 60,
    ) {}

    /**
     * @param  list<string>  $methods  Métodos HTTP que podem ser repetidos
     */
    public function middleware(array $methods = ['GET']): callable
    {
        $retry = Middleware::retry(
            fn (int $retries, RequestInterface $request, ?ResponseInterface $response = null, ?Throwable $reason = null): bool => $retries + 1 < $this->attempts
                && in_array($request->getMethod(), $methods, true)
                && $this->isTransient($response, $reason),
            fn (int $retries, ?ResponseInterface $response = null): int => $this->delayInMilliseconds($retries, $response),
        );

        // O Http::fake() lança a falha de conexão em vez de rejeitar a promessa, como faz o curl.
        return fn (callable $handler): callable => $retry(function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            try {
                return $handler($request, $options);
            } catch (ConnectException $exception) {
                return Create::rejectionFor($exception);
            }
        });
    }

    /**
     * Tempo de espera antes da próxima tentativa.
     */
    public function delayInMilliseconds(int $retries, ?ResponseInterface $response = null): int
    {
        if ($response !== null && self::isRateLimited($response)) {
            $retryAfter = $response->getHeaderLine('Retry-After');

            return (is_numeric($retryAfter) ? (int) $retryAfter : $this->rateLimitWait) * 1000;
        }

        return $this->delay * 2 ** ($retries - 1) + random_int(0, max(0, $this->delay));
    }

    /**
     * A Auvo sinaliza o limite com HTTP 403 e o texto "Rate limit"; o 429 está reservado.
     */
    public static function isRateLimited(ResponseInterface $response): bool
    {
        return $response->getStatusCode() === 429
            || ($response->getStatusCode() === 403 && stripos((string) $response->getBody(), 'rate limit') !== false);
    }

    private function isTransient(?ResponseInterface $response, ?Throwable $reason): bool
    {
        if ($response === null) {
            return $reason instanceof ConnectException;
        }

        if (self::isRateLimited($response)) {
            return $this->rateLimitWait > 0;
        }

        return $response->getStatusCode() >= 500;
    }
}
