<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;

/**
 * Orçamentos.
 *
 * A listagem exige `requestedBetween()` ou `updatedBetween()`: sem período, a API responde HTTP 400.
 */
class QuotationQuery extends QueryBuilder
{
    use CreatesRecords, UpdatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/quotations');
    }

    /**
     * Filtra pelo número público.
     */
    public function publicId(int $publicId): static
    {
        return $this->where('publicId', $publicId);
    }

    /**
     * Filtra pelos clientes.
     *
     * @param  list<int>  $customerIds
     */
    public function customerIds(array $customerIds): static
    {
        return $this->where('customersId', $customerIds);
    }

    /**
     * Filtra pelos responsáveis.
     *
     * @param  list<int>  $userIds
     */
    public function userIds(array $userIds): static
    {
        return $this->where('usersId', $userIds);
    }

    /**
     * Filtra pelos produtos.
     *
     * @param  list<int>  $productIds
     */
    public function productIds(array $productIds): static
    {
        return $this->where('productsId', $productIds);
    }

    /**
     * Filtra pelas etapas atuais.
     */
    public function stages(string ...$stages): static
    {
        return $this->where('currentStage', implode(',', $stages));
    }

    /**
     * Filtra pelo período da solicitação.
     */
    public function requestedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('requestStartDate', $this->date($from))->where('requestEndDate', $this->date($to));
    }

    /**
     * Filtra pelo período da última alteração.
     */
    public function updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('lastUpdateStartDate', $this->date($from))->where('lastUpdateEndDate', $this->date($to));
    }

    /**
     * Inclui um produto no orçamento selecionado por `find()`.
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function addProduct(array $data): array
    {
        return $this->client->send('POST', $this->resourceUri('/products'), $data);
    }

    /**
     * Altera campos de um produto do orçamento.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function updateProduct(string|int $productId, array $data): array
    {
        return $this->client->send('PUT', $this->resourceUri('/products/'.rawurlencode((string) $productId)), $this->toJsonPatch($data));
    }

    /**
     * Remove um produto do orçamento.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeProduct(string|int $productId): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/products/'.rawurlencode((string) $productId)));
    }

    /**
     * Inclui um serviço no orçamento selecionado por `find()`.
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function addService(string|int $serviceId, array $data): array
    {
        return $this->client->send('POST', $this->resourceUri('/services/'.rawurlencode((string) $serviceId)), $data);
    }

    /**
     * Altera campos de um serviço do orçamento.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function updateService(string|int $serviceId, array $data): array
    {
        return $this->client->send('PUT', $this->resourceUri('/services/'.rawurlencode((string) $serviceId)), $this->toJsonPatch($data));
    }

    /**
     * Remove um serviço do orçamento.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeService(string|int $serviceId): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/services/'.rawurlencode((string) $serviceId)));
    }

    /**
     * Inclui ou altera um custo adicional do orçamento.
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function setAdditionalCost(array $data): array
    {
        return $this->client->send('PUT', $this->resourceUri('/adicost'), $data);
    }

    /**
     * Remove um custo adicional do orçamento.
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeAdditionalCost(array $data): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/adicost'), $data);
    }
}
