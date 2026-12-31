<?php

namespace Jcf\Auvo\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PaginationTest extends TestCase
{
    #[DataProvider('concurrencies')]
    public function test_it_reads_every_page_in_order(int $concurrency): void
    {
        config(['auvo.concurrency' => $concurrency]);
        $this->fakePages('/customers', 1034);

        $customers = Auvo::customers()->getAll();

        $this->assertSame(range(1, 1034), $customers->pluck('id')->all());
        $this->assertSame(range(1, 11), $this->requestedPages('/customers'));
        $this->assertCount(1, $this->sentTo('/login'));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function concurrencies(): array
    {
        return ['uma por vez' => [1], 'em paralelo' => [4], 'mais que o total' => [50]];
    }

    #[DataProvider('resourcesWithoutPageMethod')]
    public function test_get_all_works_on_every_listing(string $resource, string $path): void
    {
        $this->fakePages($path, 150);

        $this->assertCount(150, Auvo::{$resource}()->getAll());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function resourcesWithoutPageMethod(): array
    {
        return ['users' => ['users', '/users'], 'customers' => ['customers', '/customers'], 'teams' => ['teams', '/teams']];
    }

    public function test_lazy_only_requests_the_pages_it_needs(): void
    {
        config(['auvo.concurrency' => 2]);
        $this->fakePages('/tasks', 1000);

        $tasks = Auvo::tasks()->lazy();
        Http::assertNothingSent();

        $this->assertSame(range(1, 150), $tasks->take(150)->pluck('id')->all());
        $this->assertSame([1, 2, 3], $this->requestedPages('/tasks'));
    }

    public function test_each_page_stops_when_the_callback_returns_false(): void
    {
        config(['auvo.concurrency' => 1]);
        $this->fakePages('/tasks', 1000);
        $seen = [];

        $processed = Auvo::tasks()->eachPage(function (Collection $tasks, int $page) use (&$seen): bool {
            $seen[$page] = $tasks->count();

            return $page < 2;
        });

        $this->assertSame([1 => 100, 2 => 100], $seen);
        $this->assertSame(200, $processed);
        $this->assertSame([1, 2], $this->requestedPages('/tasks'));
    }

    public function test_a_search_without_results_is_an_empty_collection(): void
    {
        $this->fakeAuvo(['/customers*' => Http::response('', 404)]);

        $this->assertTrue(Auvo::customers()->getAll()->isEmpty());
        $this->assertTrue(Auvo::customers()->lazy()->isEmpty());
        $this->assertSame(0, Auvo::customers()->count());
        $this->assertFalse(Auvo::customers()->exists());
        $this->assertSame(0, Auvo::customers()->paginate()->total());
    }

    public function test_an_error_in_any_parallel_page_interrupts_the_reading(): void
    {
        config(['auvo.retry' => 1]);
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $request->data()['page'] == 3
            ? Http::response(['Message' => 'Internal Server Error.'], 500)
            : $this->page($request, 500)]);

        $this->expectException(AuvoException::class);
        $this->expectExceptionMessage('Internal Server Error.');

        Auvo::tasks()->getAll();
    }

    public function test_a_connection_failure_in_a_parallel_page_uses_the_package_exception(): void
    {
        config(['auvo.retry' => 1]);
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $request->data()['page'] == 3
            ? $this->failedConnection()
            : $this->page($request, 500)]);

        $this->expectException(ConnectionException::class);

        Auvo::tasks()->getAll();
    }

    public function test_a_missing_page_is_reported_instead_of_truncating_the_reading(): void
    {
        $this->fakeAuvo(['/tasks*' => fn (Request $request) => $request->data()['page'] == 2
            ? Http::response('', 404)
            : $this->page($request, 500)]);

        $this->expectException(AuvoException::class);
        $this->expectExceptionMessage('não devolveu a página 2 de 5');

        Auvo::tasks()->getAll();
    }

    public function test_records_deleted_during_the_reading_shorten_it(): void
    {
        config(['auvo.concurrency' => 1]);
        $total = 250;
        $this->fakeAuvo(['/tasks*' => function (Request $request) use (&$total) {
            if ($request->data()['page'] == 3) {
                $total = 200;
            }

            return $this->page($request, $total);
        }]);

        $this->assertCount(200, Auvo::tasks()->getAll());
    }

    #[DataProvider('totalsReportedByRoutesThatIgnorePages')]
    public function test_a_route_that_ignores_the_page_is_not_read_twice(int $reportedTotal): void
    {
        $services = array_map(fn (int $id): array => ['id' => $id], range(1, 250));
        $this->fakeAuvo(['/services/obterListaServicos*' => $this->listing($services, $reportedTotal)]);

        $this->assertSame(range(1, 250), Auvo::services()->fiscalServices()->getAll()->pluck('id')->all());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function totalsReportedByRoutesThatIgnorePages(): array
    {
        return ['total zerado' => [0], 'total correto' => [250]];
    }

    public function test_unpaginated_listings_are_read_once(): void
    {
        $groups = array_map(fn (int $id): array => ['id' => $id, 'description' => "Grupo {$id}"], range(1, 130));
        $this->fakeAuvo(['/customergroups*' => Http::response(['result' => $groups])]);

        $this->assertCount(130, Auvo::customerGroups()->getAll());
        $this->assertCount(1, $this->sentTo('/customergroups'));

        $this->assertSame(130, Auvo::customerGroups()->get()->totalItems());
        $this->assertSame(130, Auvo::customerGroups()->count());

        $paginator = Auvo::customerGroups()->paginate(perPage: 50, page: 3);
        $this->assertSame(130, $paginator->total());
        $this->assertSame(range(101, 130), collect($paginator->items())->pluck('id')->all());
    }

    public function test_paginate_returns_the_laravel_paginator(): void
    {
        $this->fakePages('/equipments', 204);

        $paginator = Auvo::equipments()->name('Inversor')->paginate(perPage: 20, page: 2);

        $this->assertInstanceOf(LengthAwarePaginator::class, $paginator);
        $this->assertSame(204, $paginator->total());
        $this->assertSame(11, $paginator->lastPage());
        $this->assertSame(range(21, 40), collect($paginator->items())->pluck('id')->all());
        $this->assertSame(['name' => 'Inversor'], $this->filtersOf($this->sentTo('/equipments')->first()));
    }

    public function test_paginate_and_count_survive_routes_that_report_zero_items(): void
    {
        $this->fakeAuvo(['/tasktypes*' => fn (Request $request) => $this->page($request, 130, reportedTotal: 0)]);

        $firstPage = Auvo::taskTypes()->paginate(perPage: 50, page: 1);
        $this->assertTrue($firstPage->hasMorePages());

        $lastPage = Auvo::taskTypes()->paginate(perPage: 50, page: 3);
        $this->assertFalse($lastPage->hasMorePages());
        $this->assertSame(130, $lastPage->total());

        $this->assertSame(130, Auvo::taskTypes()->count());
    }

    public function test_count_and_exists_do_not_download_the_records(): void
    {
        $this->fakePages('/customers', 192271);

        $this->assertSame(192271, Auvo::customers()->count());
        $this->assertTrue(Auvo::customers()->exists());
        $this->assertSame(['1', '1'], $this->sentTo('/customers')->map(fn (Request $request): string => (string) $request->data()['pageSize'])->all());
    }

    public function test_the_same_query_can_be_reused(): void
    {
        $this->fakePages('/tasks', 150);
        $query = Auvo::tasks()->status(4);

        $query->count();
        $query->first(10);

        $this->assertCount(150, $query->getAll());
        $this->assertSame(['/tasks', ['paramFilter' => '{"status":4}']], $query->toRequest());
    }

    private function fakePages(string $path, int $total): void
    {
        $this->fakeAuvo(["{$path}*" => fn (Request $request) => $this->page($request, $total)]);
    }

    private function page(Request $request, int $total, ?int $reportedTotal = null): mixed
    {
        $page = (int) ($request->data()['page'] ?? 1);
        $size = (int) ($request->data()['pageSize'] ?? 10);
        $first = ($page - 1) * $size + 1;
        $ids = $first > $total ? [] : range($first, min($total, $page * $size));

        return $this->listing(array_map(fn (int $id): array => ['id' => $id], $ids), $reportedTotal ?? $total, $page, $size);
    }

    /**
     * @return list<int>
     */
    private function requestedPages(string $path): array
    {
        return $this->sentTo($path)->map(fn (Request $request): int => (int) $request->data()['page'])->all();
    }
}
