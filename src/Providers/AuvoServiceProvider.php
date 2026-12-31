<?php

namespace Jcf\Auvo\Providers;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Jcf\Auvo\Auth\AuthManager;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Http\Middleware\Throttle;
use Jcf\Auvo\Http\RetryPolicy;

class AuvoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/auvo.php', 'auvo');

        $this->app->singleton('auvo.auth', function (Application $app): AuthManager {
            $config = $this->config($app);

            if (empty($config['api_key']) || empty($config['api_token'])) {
                throw new AuvoException(
                    'As credenciais de autenticação (api_key e api_token) são obrigatórias. Defina AUVO_API_KEY e AUVO_API_TOKEN.',
                );
            }

            return new AuthManager(
                baseUri: $config['base_uri'],
                apiKey: $config['api_key'],
                apiToken: $config['api_token'],
                timeout: (int) $config['timeout'],
                connectTimeout: (int) $config['connect_timeout'],
                retryPolicy: $this->retryPolicy($app),
                throttle: $this->throttle($app),
            );
        });

        $this->app->singleton('auvo', function (Application $app): Client {
            $config = $this->config($app);

            return new Client(
                authManager: $app->make('auvo.auth'),
                baseUri: $config['base_uri'],
                timeout: (int) $config['timeout'],
                connectTimeout: (int) $config['connect_timeout'],
                retryPolicy: $this->retryPolicy($app),
                concurrency: (int) $config['concurrency'],
                throttle: $this->throttle($app),
                logRequests: (bool) $config['log_requests'],
            );
        });

        // Permite injetar o cliente pela classe: public function __construct(private Client $auvo)
        $this->app->alias('auvo', Client::class);
        $this->app->alias('auvo.auth', AuthManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/auvo.php' => config_path('auvo.php'),
            ], ['config', 'auvo-config']);
        }
    }

    /**
     * Requisição web não espera o limite liberar: recebe a RateLimitException na hora.
     */
    protected function retryPolicy(Application $app): RetryPolicy
    {
        $config = $this->config($app);

        return new RetryPolicy(
            attempts: (int) $config['retry'],
            delay: (int) $config['retry_delay'],
            rateLimitWait: $app->runningInConsole() ? (int) $config['rate_limit_wait'] : 0,
        );
    }

    protected function throttle(Application $app): ?Throttle
    {
        $requestsPerMinute = (int) $this->config($app)['requests_per_minute'];

        return $requestsPerMinute > 0
            ? new Throttle($app->make(RateLimiter::class), $requestsPerMinute, $app->runningInConsole())
            : null;
    }

    /**
     * Completa a configuração publicada em versões anteriores com as chaves novas.
     *
     * @return array<string, mixed>
     */
    protected function config(Application $app): array
    {
        return array_merge(require __DIR__.'/../../config/auvo.php', $app->make('config')->get('auvo', []));
    }
}
