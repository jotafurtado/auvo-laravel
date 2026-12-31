<?php

namespace Jcf\Auvo\Http\Middleware;

use Closure;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Sleep;
use Psr\Http\Message\RequestInterface;

/**
 * Mantém os envios abaixo do limite de 400 requisições por minuto.
 *
 * A contagem fica no cache da aplicação, porque o limite da Auvo é por IP e
 * vale para a soma de todos os workers.
 */
final class Throttle
{
    private const CACHE_KEY = 'auvo-api-requests';

    private const MAX_WAITS = 10;

    /**
     * @param  bool  $wait  Se falso, recusa na hora o envio acima do limite. Usado em requisição web, que não deve ficar presa
     */
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly int $requestsPerMinute,
        private readonly bool $wait = true,
    ) {}

    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            if ($this->reserve()) {
                return $handler($request, $options);
            }

            // Mesmo caminho de um limite sinalizado pela API: vira RateLimitException.
            return Create::promiseFor(new Response(429, ['Content-Type' => 'application/json'], (string) json_encode([
                'error' => "Limite local de {$this->requestsPerMinute} requisições por minuto atingido",
            ], JSON_UNESCAPED_UNICODE)));
        };
    }

    /**
     * Reserva uma vaga no minuto atual. O incremento é atômico, então dois
     * workers não ocupam a mesma vaga.
     */
    private function reserve(): bool
    {
        for ($waits = 0; $this->limiter->hit(self::CACHE_KEY) > $this->requestsPerMinute; $waits++) {
            if (! $this->wait || $waits === self::MAX_WAITS) {
                return false;
            }

            Sleep::for(max(1, $this->limiter->availableIn(self::CACHE_KEY)))->seconds();
        }

        return true;
    }
}
