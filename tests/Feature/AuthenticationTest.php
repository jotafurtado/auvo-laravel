<?php

namespace Jcf\Auvo\Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Exceptions\AuthenticationException;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Exceptions\RateLimitException;
use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_it_only_signs_in_when_the_first_request_is_sent(): void
    {
        $this->fakeAuvo(['/tasks*' => $this->listing([], 0)]);

        $query = Auvo::tasks()->userId(1);
        Http::assertNothingSent();

        $query->get();
        $query->get();

        $this->assertCount(1, $this->sentTo('/login'));
        $this->assertSame(['Bearer test-access-token'], $this->sentTo('/tasks')->first()->header('Authorization'));
    }

    public function test_a_long_running_process_keeps_a_valid_token(): void
    {
        $logins = 0;
        $this->fakeAuvo(['/tasks*' => $this->listing([], 0)]);
        $this->fakeLogins($logins);
        $query = Auvo::tasks();

        $query->get();
        $this->travel(29)->minutes();
        $query->get();

        $this->assertSame(2, $logins);
        $this->assertSame(
            ['Bearer token-1', 'Bearer token-2'],
            $this->sentTo('/tasks')->map(fn (Request $request): string => $request->header('Authorization')[0])->all(),
        );
    }

    public function test_a_rejected_token_is_renewed_and_the_request_is_sent_again_once(): void
    {
        $logins = 0;
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $request->hasHeader('Authorization', 'Bearer token-1')
            ? Http::response('', 401)
            : Http::response(['result' => ['taskID' => 9]], 201)]);
        $this->fakeLogins($logins);

        $created = Auvo::tasks()->create(['orientation' => 'Trocar inversor']);

        $this->assertSame(9, $created['result']['taskID']);
        $this->assertSame(2, $logins);
        $this->assertSame(
            ['Trocar inversor', 'Trocar inversor'],
            $this->sentTo('/tasks')->map(fn (Request $request): string => json_decode($request->body(), true)['orientation'])->all(),
        );
    }

    public function test_it_does_not_loop_when_the_api_keeps_rejecting_the_token(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response('', 401)]);

        try {
            Auvo::tasks()->get();
            $this->fail('Deveria lançar exceção.');
        } catch (AuthenticationException) {
            $this->assertCount(2, $this->sentTo('/tasks'));
        }
    }

    public function test_parallel_requests_share_a_single_renewal(): void
    {
        $logins = 0;
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $request->hasHeader('Authorization', 'Bearer token-1')
            ? Http::response('', 401)
            : $this->listing([['taskID' => $request->data()['page']]], 1)]);
        $this->fakeLogins($logins);

        $results = app('auvo')->getMany(array_map(fn (int $page): array => ['/tasks', ['page' => $page]], [1, 2, 3, 4]));

        $this->assertCount(4, array_filter($results));
        $this->assertSame(2, $logins);
    }

    public function test_login_failures_have_their_own_exceptions(): void
    {
        config(['auvo.rate_limit_wait' => 0]);

        foreach ([
            [Http::response('', 404), AuthenticationException::class],
            [Http::response(['error' => 'Rate limit temporarily exceeded'], 403), RateLimitException::class],
            [fn () => $this->failedConnection(), ConnectionException::class],
        ] as [$response, $expected]) {
            Http::swap(new Factory);
            Http::fake(['*' => $response]);

            try {
                Auvo::tasks()->get();
                $this->fail('Deveria lançar exceção.');
            } catch (AuvoException $exception) {
                $this->assertInstanceOf($expected, $exception);
            }
        }
    }

    private function fakeLogins(int &$logins): void
    {
        // O primeiro fake registrado tem prioridade, então troca o de login do fakeAuvo().
        $factory = Http::getFacadeRoot();
        $callbacks = (new \ReflectionProperty($factory, 'stubCallbacks'));
        $callbacks->setValue($factory, collect([function (Request $request) use (&$logins) {
            return str_contains($request->url(), '/login') ? $this->loginResponse('token-'.++$logins) : null;
        }])->merge($callbacks->getValue($factory)));
    }
}
