<?php

namespace Jcf\Auvo\Tests\Feature;

use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Exceptions\NotFoundException;
use Jcf\Auvo\Exceptions\RateLimitException;
use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Http\RetryPolicy;
use Jcf\Auvo\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HttpClientRetryTest extends TestCase
{
    public function test_it_retries_server_errors_up_to_a_successful_third_attempt(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::sequence()
            ->push('temporary failure', 500)
            ->push('temporary failure', 502)
            ->push(['result' => ['entityList' => [['taskID' => 123]]]])]);

        $response = Auvo::tasks()->taskId(123)->get();

        $this->assertSame(123, $response->entityList()->first()['taskID']);
        $this->assertCount(3, $this->sentTo('/tasks'));
    }

    public function test_it_gives_up_after_the_configured_attempts(): void
    {
        config(['auvo.retry' => 2]);
        $this->fakeAuvo(['/tasks*' => Http::response('failure', 500)]);

        try {
            Auvo::tasks()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (AuvoException $exception) {
            $this->assertSame(500, $exception->getCode());
        }

        $this->assertCount(2, $this->sentTo('/tasks'));
    }

    public function test_it_retries_reads_when_the_connection_fails(): void
    {
        $attempts = 0;
        $this->fakeAuvo(['/tasks*' => function () use (&$attempts) {
            return ++$attempts < 3 ? $this->failedConnection() : $this->listing([['taskID' => 1]], 1);
        }]);

        $this->assertCount(1, Auvo::tasks()->get());
        $this->assertSame(3, $attempts);
    }

    public function test_it_does_not_retry_not_found_responses(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response('not found', 404)]);

        try {
            Auvo::tasks()->taskId(321)->get();
            $this->fail('Deveria lançar exceção.');
        } catch (NotFoundException) {
            $this->assertCount(1, $this->sentTo('/tasks'));
        }
    }

    #[DataProvider('writes')]
    public function test_it_never_retries_writes_on_server_errors(string $method, callable $write): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response('timeout', 504)]);

        try {
            $write();
            $this->fail('Deveria lançar exceção.');
        } catch (AuvoException) {
            $this->assertCount(1, $this->sentTo('/tasks'));
            $this->assertSame($method, $this->sentTo('/tasks')->first()->method());
        }
    }

    #[DataProvider('writes')]
    public function test_it_never_retries_writes_when_the_connection_fails(string $method, callable $write): void
    {
        $attempts = 0;
        $this->fakeAuvo(['/tasks*' => function () use (&$attempts) {
            $attempts++;

            return $this->failedConnection();
        }]);

        try {
            $write();
            $this->fail('Deveria lançar exceção.');
        } catch (ConnectionException) {
            $this->assertSame(1, $attempts);
        }
    }

    /**
     * @return array<string, array{string, callable}>
     */
    public static function writes(): array
    {
        return [
            'create' => ['POST', fn () => Auvo::tasks()->create(['orientation' => 'x'])],
            'upsert' => ['PUT', fn () => Auvo::tasks()->upsert(['externalId' => 'x'])],
            'update' => ['PATCH', fn () => Auvo::tasks()->find(1)->update(['orientation' => 'x'])],
            'delete' => ['DELETE', fn () => Auvo::tasks()->find(1)->delete()],
        ];
    }

    public function test_the_public_http_client_does_not_retry_writes_either(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response('timeout', 504)]);

        try {
            Auvo::getHttpClient()->post('/tasks', ['orientation' => 'x']);
            $this->fail('Deveria lançar exceção.');
        } catch (RequestException) {
            $this->assertCount(1, $this->sentTo('/tasks'));
        }
    }

    public function test_it_retries_reads_after_the_rate_limit(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::sequence()
            ->push(['error' => 'Rate limit temporarily exceeded'], 403)
            ->push(['result' => ['entityList' => [['taskID' => 1]]]])]);

        $this->assertCount(1, Auvo::tasks()->get());
        $this->assertCount(2, $this->sentTo('/tasks'));
    }

    public function test_it_does_not_wait_for_the_rate_limit_when_disabled(): void
    {
        config(['auvo.rate_limit_wait' => 0]);
        $this->fakeAuvo(['/tasks*' => Http::response(['error' => 'Rate limit temporarily exceeded'], 403)]);

        try {
            Auvo::tasks()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (RateLimitException) {
            $this->assertCount(1, $this->sentTo('/tasks'));
        }
    }

    public function test_it_never_retries_writes_after_the_rate_limit(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response(['error' => 'Rate limit temporarily exceeded'], 403)]);

        try {
            Auvo::tasks()->create(['orientation' => 'x']);
            $this->fail('Deveria lançar exceção.');
        } catch (RateLimitException) {
            $this->assertCount(1, $this->sentTo('/tasks'));
        }
    }

    public function test_the_wait_follows_the_kind_of_failure(): void
    {
        $policy = new RetryPolicy(attempts: 3, delay: 100, rateLimitWait: 60);

        $this->assertSame(60_000, $policy->delayInMilliseconds(1, new Response(403, [], '{"error":"Rate limit temporarily exceeded"}')));
        $this->assertSame(7_000, $policy->delayInMilliseconds(1, new Response(429, ['Retry-After' => '7'])));

        $backoff = $policy->delayInMilliseconds(3, new Response(500));
        $this->assertGreaterThanOrEqual(400, $backoff);
        $this->assertLessThanOrEqual(500, $backoff);
    }

    public function test_a_plain_403_is_not_a_rate_limit(): void
    {
        $this->assertFalse(RetryPolicy::isRateLimited(new Response(403, [], 'Forbidden')));
        $this->assertTrue(RetryPolicy::isRateLimited(new Response(429)));
    }
}
