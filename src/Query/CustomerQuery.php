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
 * Clientes.
 */
class CustomerQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, ManagesAttachments, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/customers');
    }

    /**
     * Filtra pelo nome, que a API chama de `description`.
     */
    public function name(string $name): static
    {
        return $this->where('description', $name);
    }

    /**
     * Filtra pela razão social.
     */
    public function legalName(string $legalName): static
    {
        return $this->where('legalName', $legalName);
    }

    /**
     * Filtra por CPF ou CNPJ.
     */
    public function document(string $document): static
    {
        return $this->where('cpfCnpj', $document);
    }

    /**
     * Filtra pelo ID externo.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }

    /**
     * Filtra pelo segmento.
     */
    public function segmentId(int $segmentId): static
    {
        return $this->where('segmentId', $segmentId);
    }

    /**
     * Filtra pelo grupo de clientes.
     */
    public function groupId(int $groupId): static
    {
        return $this->where('groupId', $groupId);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }

    /**
     * Filtra pelos alterados a partir da data. Serve de cursor em sincronização incremental.
     */
    public function dateLastUpdate(DateTimeInterface|string $date): static
    {
        return $this->where('dateLastUpdate', $this->dateTime($date));
    }

    /**
     * Filtra pela data de cadastro.
     */
    public function creationDate(DateTimeInterface|string $date): static
    {
        return $this->where('creationDate', $this->dateTime($date));
    }

    /**
     * Cria um cliente com contatos, grupos e dados de cobrança (POST /customers/complete).
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function createComplete(array $data): array
    {
        return $this->client->send('POST', "{$this->endpoint}/complete", $data);
    }

    /**
     * Atualiza ou cria um cliente com os dados completos (PUT /customers/complete).
     *
     * @param  array<string, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function upsertComplete(array $data): array
    {
        return $this->client->send('PUT', "{$this->endpoint}/complete", $data);
    }
}
