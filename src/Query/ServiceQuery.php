<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Serviços.
 */
class ServiceQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/services');
    }

    /**
     * Filtra pelo ID (GUID).
     */
    public function id(string $id): static
    {
        return $this->where('id', $id);
    }

    /**
     * Filtra pelo título.
     */
    public function title(string $title): static
    {
        return $this->where('title', $title);
    }

    /**
     * Filtra pela descrição.
     */
    public function description(string $description): static
    {
        return $this->where('description', $description);
    }

    /**
     * Filtra pelo código externo.
     */
    public function externalCode(string $externalCode): static
    {
        return $this->where('externalCode', $externalCode);
    }

    /**
     * Filtra pelo preço.
     */
    public function price(float $price): static
    {
        return $this->where('price', $price);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }

    /**
     * Filtra pelo serviço fiscal (GUID).
     */
    public function fiscalServiceId(string $fiscalServiceId): static
    {
        return $this->where('fiscalServiceId', $fiscalServiceId);
    }

    /**
     * Consulta a lista de serviços fiscais.
     */
    public function fiscalServices(): ResourceQuery
    {
        return new ResourceQuery($this->client, "{$this->endpoint}/obterListaServicos");
    }
}
