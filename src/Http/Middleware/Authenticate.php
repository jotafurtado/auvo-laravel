<?php

namespace Jcf\Auvo\Http\Middleware;

use Closure;
use GuzzleHttp\Promise\Promise;
use GuzzleHttp\Promise\PromiseInterface;
use Jcf\Auvo\Auth\AuthManager;
use Jcf\Auvo\Exceptions\AuthenticationException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Assina cada envio com um token válido.
 *
 * O token é resolvido na hora do envio, e não na criação do cliente, para que
 * filas e servidores persistentes continuem autenticados depois de 30 minutos.
 */
final class Authenticate
{
    private ?Promise $renewal = null;

    public function __construct(private readonly AuthManager $auth) {}

    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $token = $this->auth->getAccessToken();

            return $handler($this->sign($request, $token), $options)->then(
                function (ResponseInterface $response) use ($handler, $request, $options, $token) {
                    if ($response->getStatusCode() !== 401) {
                        return $response;
                    }

                    // Um 401 não chegou a ser processado: renova e reenvia uma única vez.
                    return $this->renew($token)->then(function (?string $token) use ($handler, $request, $options, $response) {
                        if ($token === null) {
                            return $response;
                        }

                        if ($request->getBody()->isSeekable()) {
                            $request->getBody()->rewind();
                        }

                        unset($options['delay']);

                        return $handler($this->sign($request, $token), $options);
                    });
                },
            );
        };
    }

    /**
     * Troca o token recusado, ou resolve com `null` se a API recusar as credenciais.
     *
     * Em envios paralelos, o login de um 401 processa os outros 401 enquanto
     * espera a resposta. Eles aguardam a mesma renovação em vez de abrir outra.
     */
    private function renew(string $rejectedToken): PromiseInterface
    {
        if ($this->renewal !== null) {
            return $this->renewal;
        }

        $renewal = $this->renewal = new Promise;

        try {
            $renewal->resolve($this->auth->renew($rejectedToken));
        } catch (AuthenticationException) {
            $renewal->resolve(null);
        } catch (Throwable $exception) {
            $renewal->reject($exception);
        } finally {
            $this->renewal = null;
        }

        return $renewal;
    }

    private function sign(RequestInterface $request, string $token): RequestInterface
    {
        return $request->withHeader('Authorization', "Bearer {$token}");
    }
}
