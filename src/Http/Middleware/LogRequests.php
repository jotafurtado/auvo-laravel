<?php

namespace Jcf\Auvo\Http\Middleware;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Registra cada envio sem token, corpo ou valor de filtro, que podem conter
 * credencial e dado pessoal.
 */
final class LogRequests
{
    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $startedAt = microtime(true);

            return $handler($request, $options)->then(function (ResponseInterface $response) use ($request, $startedAt) {
                parse_str($request->getUri()->getQuery(), $query);
                $filters = json_decode(is_string($query['paramFilter'] ?? null) ? $query['paramFilter'] : '', true);

                Log::log($response->getStatusCode() >= 400 ? 'warning' : 'debug', 'Auvo API request', [
                    'method' => $request->getMethod(),
                    'path' => $request->getUri()->getPath(),
                    'page' => $query['page'] ?? null,
                    'filters' => is_array($filters) ? array_keys($filters) : [],
                    'status' => $response->getStatusCode(),
                    'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ]);

                return $response;
            });
        };
    }
}
