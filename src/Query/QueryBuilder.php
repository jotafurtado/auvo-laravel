<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use Illuminate\Support\Traits\Tappable;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\NotFoundException;
use Jcf\Auvo\Http\AuvoResponse;
use Jcf\Auvo\Http\Client;

abstract class QueryBuilder
{
    use Conditionable, Macroable, Tappable;

    /**
     * Filtros enviados como JSON em `paramFilter`.
     *
     * @var array<string, mixed>
     */
    protected array $filters = [];

    /**
     * Parâmetros enviados direto na query string (page, pageSize, order, selectfields).
     *
     * @var array<string, mixed>
     */
    protected array $params = [];

    /**
     * @var array<array-key, mixed>
     */
    protected array $data = [];

    protected ?string $resourceId = null;

    public function __construct(
        protected Client $client,
        protected string $endpoint,
    ) {}

    /**
     * Adiciona um filtro pelo nome usado na API.
     *
     * A Auvo ignora filtro desconhecido e devolve a base inteira, sem erro.
     * Confira o nome na referência oficial antes de usar.
     */
    public function where(string $key, mixed $value): static
    {
        $this->filters[$key] = $value;

        return $this;
    }

    /**
     * Adiciona um parâmetro direto de query string.
     */
    public function param(string $key, mixed $value): static
    {
        $this->params[$key] = $value;

        return $this;
    }

    /**
     * Define múltiplos parâmetros de uma vez.
     *
     * @param  array<string, mixed>  $params
     */
    public function setParams(array $params): static
    {
        $this->params = array_merge($this->params, $params);

        return $this;
    }

    /**
     * Define o ID do recurso específico.
     */
    public function find(string|int $id): static
    {
        $this->resourceId = (string) $id;

        return $this;
    }

    /**
     * Define os dados para as operações de escrita.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Define a página.
     */
    public function page(int $page): static
    {
        return $this->param('page', $page);
    }

    /**
     * Define a quantidade de registros por página. O máximo da API é 100.
     */
    public function pageSize(int $size): static
    {
        return $this->param('pageSize', $size);
    }

    /**
     * Define a ordenação: "asc" ou "desc".
     */
    public function order(string $order): static
    {
        return $this->param('order', $order);
    }

    /**
     * Executa a consulta.
     *
     * @return AuvoResponse|array<array-key, mixed> AuvoResponse em listagens, array em recurso único
     *
     * @throws AuvoException
     */
    public function get(): AuvoResponse|array
    {
        [$uri, $query] = $this->toRequest();

        $data = $this->normalize($this->client->get($uri, $query));

        return $this->resourceId === null && AuvoResponse::isListing($data) ? new AuvoResponse($data) : $data;
    }

    /**
     * Busca uma única entidade pelo ID.
     *
     * @return Collection<string, mixed>
     *
     * @throws NotFoundException|AuvoException
     */
    public function first(string|int $id): Collection
    {
        $data = (clone $this)->find($id)->get();

        /** @var array<string, mixed> $entity */
        $entity = $data instanceof AuvoResponse
            ? ($data->entityList()->first() ?? [])
            : ($data['result']['entityList'][0] ?? $data['result'] ?? $data);

        return new Collection($entity);
    }

    /**
     * Retorna um objeto para percorrer todas as páginas.
     */
    public function allPages(): AllPagesQuery
    {
        return new AllPagesQuery($this, $this->client);
    }

    /**
     * Busca todas as páginas e devolve uma Collection única.
     *
     * Para volumes grandes, prefira `lazy()` ou `eachPage()`, que não guardam tudo em memória.
     *
     * @return Collection<int, array<string, mixed>>
     *
     * @throws AuvoException
     */
    public function getAll(): Collection
    {
        return $this->allPages()->get();
    }

    /**
     * Percorre todos os registros buscando as páginas sob demanda.
     *
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function lazy(): LazyCollection
    {
        return $this->allPages()->lazy();
    }

    /**
     * Percorre as páginas em ordem. Devolver `false` interrompe a leitura.
     *
     * @param  callable(Collection<int, array<string, mixed>>, int): mixed  $callback
     * @return int Total de entidades processadas
     *
     * @throws AuvoException
     */
    public function eachPage(callable $callback): int
    {
        return $this->allPages()->eachPage($callback);
    }

    /**
     * Pagina no formato do Laravel, pronto para views e JSON.
     *
     * Nas rotas que não informam o total, a contagem cresce conforme se avança.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     *
     * @throws AuvoException
     */
    public function paginate(int $perPage = 50, string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        $page ??= Paginator::resolveCurrentPage($pageName);
        $response = (clone $this)->page($page)->pageSize($perPage)->listing();
        $items = $response->entityList();
        $total = $response->totalItems();

        if (! $response->isPaginated()) {
            $items = $items->forPage($page, $perPage)->values();
        } elseif ($total === 0 && $items->isNotEmpty()) {
            $hasNextPage = $response->hasNextPageLink() || $items->count() >= $perPage;
            $total = ($page - 1) * $perPage + $items->count() + ($hasNextPage ? 1 : 0);
        }

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => $pageName,
        ]);
    }

    /**
     * Conta os registros sem trazê-los, exceto nas rotas que não informam o total.
     *
     * @throws AuvoException
     */
    public function count(): int
    {
        $response = (clone $this)->page(1)->pageSize(1)->listing();

        return $response->totalItems() > 0 || $response->count() === 0
            ? $response->totalItems()
            : (clone $this)->getAll()->count();
    }

    /**
     * Verifica se a consulta devolve ao menos um registro.
     *
     * @throws AuvoException
     */
    public function exists(): bool
    {
        return (clone $this)->page(1)->pageSize(1)->listing()->count() > 0;
    }

    /**
     * URI e query string da consulta.
     *
     * @internal
     *
     * @return array{string, array<string, mixed>}
     */
    public function toRequest(): array
    {
        $query = $this->params;

        if ($this->filters !== []) {
            $query['paramFilter'] = json_encode($this->filters, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return [$this->buildUri(), $query];
    }

    /**
     * Ajusta o corpo recebido antes de entregá-lo.
     *
     * @internal
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function normalize(array $data): array
    {
        return $data;
    }

    /**
     * Executa a listagem tratando o HTTP 404 como resultado vazio.
     *
     * @throws AuvoException
     */
    protected function listing(): AuvoResponse
    {
        try {
            $response = $this->get();
        } catch (NotFoundException) {
            $response = [];
        }

        return $response instanceof AuvoResponse ? $response : new AuvoResponse($response);
    }

    protected function buildUri(string $path = ''): string
    {
        $uri = $this->endpoint;

        if ($this->resourceId !== null && $this->resourceId !== '') {
            $uri .= '/'.rawurlencode($this->resourceId);
        }

        return $uri.$path;
    }

    /**
     * URI do recurso selecionado por `find()`, exigida nas operações sobre um registro.
     *
     * @throws AuvoException
     */
    protected function resourceUri(string $path = ''): string
    {
        if ($this->resourceId === null || $this->resourceId === '') {
            throw new AuvoException('É necessário informar o ID do recurso com find() para esta operação.');
        }

        return $this->buildUri($path);
    }

    /**
     * Data no formato aceito pelos filtros, sem hora.
     */
    protected function date(DateTimeInterface|string $date): string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;
    }

    /**
     * Data e hora no formato aceito pelos filtros. Texto sem hora recebe `$defaultTime`.
     */
    protected function dateTime(DateTimeInterface|string $date, string $defaultTime = '00:00:00'): string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d\TH:i:s');
        }

        return str_contains($date, 'T') ? $date : "{$date}T{$defaultTime}";
    }
}
