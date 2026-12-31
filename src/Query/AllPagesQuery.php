<?php

namespace Jcf\Auvo\Query;

use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\AuvoResponse;
use Jcf\Auvo\Http\Client;

/**
 * Percorre todas as páginas de uma consulta.
 *
 * Quando a API informa o total, as páginas são buscadas em paralelo, em blocos,
 * e entregues na ordem. Sem o total, a leitura segue página a página.
 */
class AllPagesQuery
{
    protected const PAGE_SIZE = 100;

    public function __construct(
        protected QueryBuilder $queryBuilder,
        protected Client $client,
    ) {}

    /**
     * Itera página a página, em ordem. Devolver `false` interrompe a leitura.
     *
     * @param  callable(Collection<int, array<string, mixed>>, int): mixed  $callback
     * @return int Total de entidades processadas
     *
     * @throws AuvoException
     */
    public function eachPage(callable $callback): int
    {
        $total = 0;

        foreach ($this->pages() as $page => $response) {
            $entities = $response->entityList();
            $total += $entities->count();

            if ($callback($entities, $page) === false) {
                break;
            }
        }

        return $total;
    }

    /**
     * Busca todas as páginas e devolve uma Collection única.
     *
     * @return Collection<int, array<string, mixed>>
     *
     * @throws AuvoException
     */
    public function get(): Collection
    {
        $entities = [];

        foreach ($this->pages() as $response) {
            foreach ($response->toArray() as $entity) {
                $entities[] = $entity;
            }
        }

        return new Collection($entities);
    }

    /**
     * Percorre todos os registros buscando as páginas sob demanda.
     *
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function lazy(): LazyCollection
    {
        return new LazyCollection(function (): Generator {
            foreach ($this->pages() as $response) {
                foreach ($response->toArray() as $entity) {
                    yield $entity;
                }
            }
        });
    }

    /**
     * @return Generator<int, AuvoResponse>
     *
     * @throws AuvoException
     */
    protected function pages(): Generator
    {
        $pages = [1];
        $previous = null;
        $delivered = 0;

        while ($pages !== []) {
            foreach ($this->fetch($pages) as $page => $response) {
                if ($response === null || $response->count() === 0) {
                    $this->ensureNothingIsMissing($page, $previous);

                    return;
                }

                if ($previous !== null && $this->isRepeated($previous, $response)) {
                    return;
                }

                yield $page => $response;

                $previous = $response;
                $delivered += $response->count();

                if ($response->totalItems() > 0 && $delivered >= $response->totalItems()) {
                    return;
                }

                $pages = $this->pagesAfter($page, $response);
            }
        }
    }

    /**
     * Páginas do próximo bloco.
     *
     * @return list<int>
     */
    protected function pagesAfter(int $page, AuvoResponse $response): array
    {
        if (! $response->isPaginated()) {
            return [];
        }

        if ($page < $response->lastPage()) {
            return range($page + 1, min($response->lastPage(), $page + $this->client->concurrency()));
        }

        // Rotas como /tasktypes informam totalItems zero: segue enquanto a página vier cheia.
        $mayHaveMore = $response->hasNextPageLink()
            || ($response->totalItems() === 0 && $response->count() >= self::PAGE_SIZE);

        return $mayHaveMore ? [$page + 1] : [];
    }

    /**
     * Sem o total, uma rota que ignora a paginação devolveria a mesma lista para sempre.
     */
    protected function isRepeated(AuvoResponse $previous, AuvoResponse $response): bool
    {
        return $response->totalItems() === 0 && $response->toArray() === $previous->toArray();
    }

    /**
     * Uma página vazia antes do fim anunciado só é normal se registros foram
     * excluídos durante a leitura. Nos demais casos, avisa em vez de truncar.
     *
     * @throws AuvoException
     */
    protected function ensureNothingIsMissing(int $page, ?AuvoResponse $previous): void
    {
        if ($previous === null || $page > $previous->lastPage()) {
            return;
        }

        $lastPage = $this->fetch([1])[1]?->lastPage() ?? 0;

        if ($page <= $lastPage) {
            throw new AuvoException("Leitura incompleta: a API Auvo não devolveu a página {$page} de {$lastPage}.");
        }
    }

    /**
     * @param  non-empty-list<int>  $pages
     * @return array<int, AuvoResponse|null>
     *
     * @throws AuvoException
     */
    protected function fetch(array $pages): array
    {
        $results = $this->client->getMany(array_map(
            fn (int $page): array => (clone $this->queryBuilder)->page($page)->pageSize(self::PAGE_SIZE)->toRequest(),
            $pages,
        ));

        return array_combine($pages, array_map(
            fn (?array $data): ?AuvoResponse => $data === null ? null : new AuvoResponse($this->queryBuilder->normalize($data)),
            $results,
        ));
    }
}
