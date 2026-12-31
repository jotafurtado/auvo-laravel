<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\ManagesAttachments;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Equipamentos.
 */
class EquipmentQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, ManagesAttachments, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/equipments');
    }

    /**
     * Filtra pelo nome.
     */
    public function name(string $name): static
    {
        return $this->where('name', $name);
    }

    /**
     * Filtra pelo identificador, como o número de série.
     */
    public function identifier(string $identifier): static
    {
        return $this->where('identifier', $identifier);
    }

    /**
     * Filtra pelo ID externo.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }

    /**
     * Filtra pelo cliente associado.
     */
    public function customerId(int $customerId): static
    {
        return $this->where('associatedCustomerId', $customerId);
    }

    /**
     * Filtra pelo colaborador associado.
     */
    public function userId(int $userId): static
    {
        return $this->where('associatedUserId', $userId);
    }

    /**
     * Filtra pelo equipamento pai.
     */
    public function parentId(int $parentId): static
    {
        return $this->where('parentEquipmentId', $parentId);
    }

    /**
     * Filtra pela categoria.
     */
    public function categoryId(int $categoryId): static
    {
        return $this->where('categoryId', $categoryId);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }

    /**
     * Filtra pelo início da garantia.
     */
    public function warrantyStartDate(DateTimeInterface|string $date): static
    {
        return $this->where('warrantyStartDate', $this->date($date));
    }

    /**
     * Filtra pelo fim da garantia.
     */
    public function warrantyEndDate(DateTimeInterface|string $date): static
    {
        return $this->where('warrantyEndDate', $this->date($date));
    }

    /**
     * Busca o link do QR code pelo identificador do equipamento.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function qrCode(string $identifier): array
    {
        return $this->client->get("{$this->endpoint}/qrcode", ['identifier' => $identifier]);
    }
}
