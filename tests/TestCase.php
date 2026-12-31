<?php

namespace Jcf\Auvo\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Providers\AuvoServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AuvoServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('auvo.api_key', 'test-api-key');
        $app['config']->set('auvo.api_token', 'test-api-token');
        $app['config']->set('auvo.base_uri', 'https://api.test.com/v2');
    }

    /**
     * @param  array<string, mixed>  $responses  Respostas por rota, sem o endereço da API
     */
    protected function fakeAuvo(array $responses = []): void
    {
        $fakes = ['api.test.com/v2/login/' => $this->loginResponse()];

        foreach ($responses as $path => $response) {
            $fakes["api.test.com/v2{$path}"] = $response;
        }

        Http::preventStrayRequests();
        Http::fake($fakes);
    }

    protected function loginResponse(string $accessToken = 'test-access-token'): PromiseInterface
    {
        return Http::response(['result' => [
            'authenticated' => true,
            'accessToken' => $accessToken,
            'created' => '2026-12-31 11:40:14',
            'expiration' => '2026-12-31 16:00:54',
            'message' => 'OK',
        ]]);
    }

    /**
     * @param  list<array<string, mixed>>  $entities
     */
    protected function listing(array $entities, int $total, int $page = 1, int $pageSize = 100): PromiseInterface
    {
        return Http::response(['result' => [
            'entityList' => $entities,
            'pagedSearchReturnData' => ['order' => 0, 'pageSize' => $pageSize, 'page' => $page, 'totalItems' => $total],
            'links' => [],
        ]]);
    }

    protected function failedConnection(): PromiseInterface
    {
        return Create::rejectionFor(new ConnectException('Connection timed out', new PsrRequest('GET', 'https://api.test.com/v2')));
    }

    /**
     * @return Collection<int, Request>
     */
    protected function sentTo(string $path): Collection
    {
        return Http::recorded(fn (Request $request): bool => str_starts_with((string) parse_url($request->url(), PHP_URL_PATH), "/v2{$path}"))
            ->map(fn (array $pair): Request => $pair[0])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function filtersOf(Request $request): array
    {
        return json_decode($request->data()['paramFilter'] ?? '{}', true);
    }
}
