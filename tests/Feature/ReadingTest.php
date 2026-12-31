<?php

namespace Jcf\Auvo\Tests\Feature;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Jcf\Auvo\Auth\AuthManager;
use Jcf\Auvo\Enums\TaskPriority;
use Jcf\Auvo\Enums\TaskStatusFilter;
use Jcf\Auvo\Exceptions\AuthenticationException;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Exceptions\NotFoundException;
use Jcf\Auvo\Exceptions\RateLimitException;
use Jcf\Auvo\Exceptions\ValidationException;
use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Http\Middleware\Throttle;
use Jcf\Auvo\Http\RetryPolicy;
use Jcf\Auvo\Query\TaskQuery;
use Jcf\Auvo\Tests\TestCase;

class ReadingTest extends TestCase
{
    public function test_filters_use_the_names_the_api_understands(): void
    {
        $this->fakeAuvo(['/*' => $this->listing([], 0)]);

        Auvo::tasks()
            ->period(Carbon::parse('2026-12-01'), '2026-12-31')
            ->userId(10)
            ->customerGroupId(20)
            ->status(TaskStatusFilter::WithPendency)
            ->priority(TaskPriority::High)
            ->get();

        $this->assertSame([
            'startDate' => '2026-12-01T00:00:00',
            'endDate' => '2026-12-31T23:59:59',
            'idUserTo' => 10,
            'customerGroupId' => 20,
            'status' => 5,
            'priority' => 3,
        ], $this->filtersOf($this->sentTo('/tasks')->sole()));

        Auvo::customers()->name('São João')->document('12345678000190')->active(false)->get();

        $this->assertSame(
            ['description' => 'São João', 'cpfCnpj' => '12345678000190', 'active' => false],
            $this->filtersOf($this->sentTo('/customers')->sole()),
        );
    }

    public function test_queries_support_the_laravel_builder_helpers(): void
    {
        TaskQuery::macro('late', fn () => $this->where('late', true));

        [, $query] = Auvo::tasks()
            ->when(true, fn (TaskQuery $query) => $query->teamId(1))
            ->unless(true, fn (TaskQuery $query) => $query->teamId(2))
            ->late()
            ->order('desc')
            ->toRequest();

        $this->assertSame(['order' => 'desc', 'paramFilter' => '{"teamId":1,"late":true}'], $query);
        TaskQuery::flushMacros();
    }

    public function test_gps_positions_are_normalized_to_camel_case(): void
    {
        $this->fakeAuvo(['/gps*' => Http::response(['result' => [
            'EntityList' => [['UserId' => 7, 'Latitude' => -16.6, 'BatteryLevel' => 85]],
            'PagedSearchReturnData' => ['Order' => 0, 'PageSize' => 100, 'Page' => 1, 'TotalItems' => 1],
            'Links' => [['Href' => 'x', 'Rel' => 'self']],
        ]])]);

        $response = Auvo::gps()->onDate('2026-12-30')->lastKnownPosition()->get();

        $this->assertSame(1, $response->totalItems());
        $this->assertSame([['userId' => 7, 'latitude' => -16.6, 'batteryLevel' => 85]], $response->toArray());
        $this->assertSame([['userId' => 7, 'latitude' => -16.6, 'batteryLevel' => 85]], Auvo::gps()->getAll()->all());
    }

    public function test_responses_behave_like_laravel_collections(): void
    {
        $this->fakeAuvo(['/tasks*' => $this->listing([['taskID' => 1], ['taskID' => 2]], 2)]);

        $response = Auvo::tasks()->get();

        $this->assertCount(2, $response);
        $this->assertSame([1, 2], $response->pluck('taskID')->all());
        $this->assertSame('[{"taskID":1},{"taskID":2}]', json_encode($response));
        $this->assertSame([['taskID' => 1], ['taskID' => 2]], iterator_to_array($response));
    }

    public function test_sub_resources_have_their_own_queries(): void
    {
        $this->fakeAuvo([
            '/customergroups/9/clients' => Http::response(['result' => [['id' => 1], ['id' => 2]]]),
            '/teams/4/users*' => $this->listing([['userID' => 8]], 1),
            '/tickets/status*' => Http::response(['result' => [['id' => 1, 'statusType' => 'Aberto']]]),
            '/equipments/qrcode*' => Http::response(['result' => ['qrCodeUrl' => 'https://exemplo.com/q']]),
        ]);

        $this->assertCount(2, Auvo::customerGroups()->customers(9)->get());
        $this->assertCount(1, Auvo::teams()->members(4)->getAll());
        $this->assertSame('Aberto', Auvo::tickets()->statuses()->get()->first()['statusType']);
        $this->assertSame('https://exemplo.com/q', Auvo::equipments()->qrCode('INV-1')['result']['qrCodeUrl']);
    }

    public function test_errors_are_exposed_in_a_single_format(): void
    {
        $this->fakeAuvo([
            '/tickets*' => Http::response([
                ['message' => 'Bad request', 'target' => 'startDate', 'errorCode' => 73, 'errors' => ['Invalid Date']],
                ['message' => 'Bad request', 'target' => 'endDate', 'errorCode' => 74, 'errors' => ['Invalid Date']],
            ], 400),
            '/receivables*' => Http::response(['message' => 'Bad request', 'target' => 'customerId', 'errorCode' => 2023, 'errors' => ['Customer not found']], 400),
        ]);

        try {
            Auvo::tickets()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (ValidationException $exception) {
            $this->assertSame(73, $exception->errorCode());
            $this->assertCount(2, $exception->errors());
            $this->assertSame(400, $exception->response()?->status());
            $this->assertStringContainsString('startDate: Invalid Date | endDate: Invalid Date', $exception->getMessage());
        }

        try {
            Auvo::receivables()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (ValidationException $exception) {
            $this->assertSame(2023, $exception->errorCode());
            $this->assertCount(1, $exception->errors());
        }
    }

    public function test_every_exception_can_be_caught_by_the_base_class(): void
    {
        foreach ([AuthenticationException::class, ConnectionException::class, NotFoundException::class, RateLimitException::class, ValidationException::class] as $class) {
            $this->assertInstanceOf(AuvoException::class, new $class('x'));
        }
    }

    public function test_the_throttle_holds_requests_above_the_limit(): void
    {
        Sleep::fake(syncWithCarbon: true);
        config(['auvo.requests_per_minute' => 3]);
        $this->fakeAuvo(['/tasks*' => $this->listing([], 0)]);

        // O login também conta para o limite.
        Auvo::tasks()->get();
        Auvo::tasks()->get();
        Sleep::assertNeverSlept();

        Auvo::tasks()->get();
        Sleep::assertSleptTimes(1);
        $this->assertCount(3, $this->sentTo('/tasks'));
    }

    public function test_a_web_request_above_the_limit_fails_at_once_without_reaching_the_api(): void
    {
        Sleep::fake();
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $this->listing([['taskID' => $request->data()['page']]], 500, (int) $request->data()['page'])]);

        // Uma vaga para o login e duas para as páginas.
        $throttle = new Throttle(app(RateLimiter::class), requestsPerMinute: 3, wait: false);
        $auth = new AuthManager('https://api.test.com/v2', 'key', 'token', throttle: $throttle);
        $client = new Client($auth, 'https://api.test.com/v2', retryPolicy: new RetryPolicy(rateLimitWait: 0), throttle: $throttle);

        try {
            $client->tasks()->getAll();
            $this->fail('Deveria lançar exceção.');
        } catch (RateLimitException $exception) {
            $this->assertStringContainsString('Limite local de 3 requisições', $exception->getMessage());
        }

        $this->assertCount(2, $this->sentTo('/tasks'));
        Sleep::assertNeverSlept();
    }

    public function test_the_throttle_gives_up_when_no_slot_is_ever_released(): void
    {
        Sleep::fake();
        $throttle = new Throttle(app(RateLimiter::class), requestsPerMinute: 1);
        $handler = $throttle(fn () => Create::promiseFor(new Response(200)));
        $request = new PsrRequest('GET', '/');

        $this->assertSame(200, $handler($request, [])->wait()->getStatusCode());
        $this->assertSame(429, $handler($request, [])->wait()->getStatusCode());
        Sleep::assertSleptTimes(10);
    }

    public function test_exception_messages_leave_out_the_raw_body(): void
    {
        $this->fakeAuvo(['/customers*' => Http::response('{"cliente":"12345678901"}', 500)]);
        config(['auvo.retry' => 1]);

        try {
            Auvo::customers()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (AuvoException $exception) {
            $this->assertStringNotContainsString('12345678901', $exception->getMessage());
            $this->assertStringContainsString('12345678901', (string) $exception->response()?->body());
        }
    }

    public function test_logs_leave_out_credentials_and_personal_data(): void
    {
        Log::spy();
        config(['auvo.log_requests' => true]);
        $this->fakeAuvo(['/customers*' => $this->listing([['cpfCnpj' => '12345678901']], 1)]);

        Auvo::customers()->document('12345678901')->get();

        Log::shouldHaveReceived('log')->once()->withArgs(function (string $level, string $message, array $context): bool {
            $line = $message.json_encode($context);

            return $level === 'debug'
                && $context['filters'] === ['cpfCnpj']
                && $context['path'] === '/v2/customers'
                && $context['status'] === 200
                && ! str_contains($line, '12345678901')
                && ! str_contains($line, 'test-access-token');
        });
    }

    public function test_the_client_can_be_injected_by_class(): void
    {
        $this->assertSame(app('auvo'), app(Client::class));
        $this->assertSame(app('auvo.auth'), app(AuthManager::class));
    }

    public function test_a_config_file_published_by_an_older_version_still_works(): void
    {
        config(['auvo' => ['api_key' => 'k', 'api_token' => 't', 'base_uri' => 'https://api.test.com/v2', 'timeout' => '20', 'retry' => '3', 'retry_delay' => '250']]);
        $this->fakeAuvo(['/tasks*' => $this->listing([], 0)]);

        $this->assertCount(0, Auvo::tasks()->get());
        $this->assertSame(4, app('auvo')->concurrency());
    }
}
