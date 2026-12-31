<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByDescription;
use Jcf\Auvo\Query\Concerns\ManagesAttachments;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Produtos.
 */
class ProductQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, FiltersByDescription, ManagesAttachments, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/products');
    }

    /**
     * Filtra pelo nome.
     */
    public function name(string $name): static
    {
        return $this->where('name', $name);
    }

    /**
     * Filtra pelo ID externo.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }

    /**
     * Filtra pela categoria.
     */
    public function categoryId(int $categoryId): static
    {
        return $this->where('categoryId', $categoryId);
    }

    /**
     * Filtra pelo equipamento associado.
     */
    public function equipmentId(int $equipmentId): static
    {
        return $this->where('associatedEquipmentId', $equipmentId);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }

    /**
     * Filtra os produtos abaixo do estoque mínimo.
     */
    public function belowMinimumStock(bool $below = true): static
    {
        return $this->where('lowerThanMinimumStock', $below);
    }

    /**
     * Define o estoque de um produto com um colaborador.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function setEmployeeStock(int $userId, string $productId, float $amount): array
    {
        return $this->client->send('PUT', "{$this->endpoint}/employee-product-stock", [
            'userId' => $userId,
            'productId' => $productId,
            'amount' => $amount,
        ]);
    }
}
