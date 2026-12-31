<?php

namespace Jcf\Auvo\Http;

use Countable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/**
 * Encapsula uma listagem da API Auvo.
 *
 * A maioria das rotas devolve `result.entityList` com os dados de paginação em
 * `result.pagedSearchReturnData`. Algumas (grupos de clientes, status de
 * chamado) devolvem a lista direto em `result`, sem paginação.
 *
 * @mixin Collection<int, array<string, mixed>>
 *
 * @implements Arrayable<int, array<string, mixed>>
 * @implements IteratorAggregate<int, array<string, mixed>>
 */
class AuvoResponse implements Arrayable, Countable, IteratorAggregate, JsonSerializable
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public function __construct(protected array $data) {}

    /**
     * Indica se o corpo é uma listagem.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function isListing(array $data): bool
    {
        $result = $data['result'] ?? null;

        return is_array($result) && (array_key_exists('entityList', $result) || array_is_list($result));
    }

    /**
     * Retorna a lista de entidades como Collection.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function entityList(): Collection
    {
        $result = $this->result();

        return new Collection($this->isPaginated() ? ($result['entityList'] ?? []) : $result);
    }

    /**
     * Retorna os dados de paginação como Collection.
     *
     * @return Collection<string, mixed>
     */
    public function pagedSearchReturnData(): Collection
    {
        $result = $this->result();

        // A documentação oficial usa `pageInformation`; a API responde `pagedSearchReturnData`.
        return new Collection($result['pagedSearchReturnData'] ?? $result['pageInformation'] ?? []);
    }

    /**
     * Retorna os links HATEOAS como Collection.
     *
     * @return Collection<int, mixed>
     */
    public function links(): Collection
    {
        return new Collection($this->result()['links'] ?? []);
    }

    /**
     * Total de itens informado pela API.
     *
     * Algumas rotas, como `/tasktypes`, informam zero mesmo com resultados.
     */
    public function totalItems(): int
    {
        return $this->isPaginated()
            ? (int) $this->pagedSearchReturnData()->get('totalItems', 0)
            : $this->count();
    }

    /**
     * Retorna a página atual.
     */
    public function currentPage(): int
    {
        return (int) $this->pagedSearchReturnData()->get('page', 1);
    }

    /**
     * Retorna o tamanho da página.
     */
    public function pageSize(): int
    {
        return (int) $this->pagedSearchReturnData()->get('pageSize', 0);
    }

    /**
     * Última página, ou zero quando a API não informa o total.
     */
    public function lastPage(): int
    {
        $totalPages = (int) $this->pagedSearchReturnData()->get('totalPages', 0);

        if ($totalPages > 0) {
            return $totalPages;
        }

        return $this->pageSize() > 0 ? (int) ceil($this->totalItems() / $this->pageSize()) : 0;
    }

    /**
     * Verifica se há mais páginas disponíveis.
     */
    public function hasMorePages(): bool
    {
        return $this->currentPage() < $this->lastPage();
    }

    /**
     * Verifica se a resposta inclui link HATEOAS para a próxima página.
     */
    public function hasNextPageLink(): bool
    {
        return $this->links()->contains(
            fn (mixed $link): bool => is_array($link) && ($link['rel'] ?? '') === 'nextPage',
        );
    }

    /**
     * Indica se a rota pagina os resultados.
     */
    public function isPaginated(): bool
    {
        return ! array_is_list($this->result());
    }

    /**
     * Retorna o corpo completo da resposta como Collection.
     *
     * @return Collection<array-key, mixed>
     */
    public function raw(): Collection
    {
        return new Collection($this->data);
    }

    /**
     * Quantidade de entidades nesta página.
     */
    public function count(): int
    {
        return $this->entityList()->count();
    }

    public function getIterator(): Traversable
    {
        return $this->entityList()->getIterator();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->entityList()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Delega métodos não encontrados para a Collection de entidades.
     *
     * Exemplo: $response->map(...), $response->filter(...), $response->pluck(...).
     *
     * @param  array<array-key, mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->entityList()->{$method}(...$parameters);
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function result(): array
    {
        $result = $this->data['result'] ?? [];

        return is_array($result) ? $result : [];
    }
}
