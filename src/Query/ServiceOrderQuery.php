<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;

/**
 * Ordens de serviço. O identificador é o código, e não o ID.
 */
class ServiceOrderQuery extends QueryBuilder
{
    use CreatesRecords, UpdatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/serviceorders');
    }

    /**
     * Filtra pelos códigos de projeto.
     */
    public function projectCodes(int|string ...$ids): static
    {
        return $this->where('projectCodes', implode(',', $ids));
    }

    /**
     * Filtra pelos códigos externos.
     */
    public function externalCodes(int|string ...$ids): static
    {
        return $this->where('externalCodes', implode(',', $ids));
    }

    /**
     * Filtra pela descrição.
     */
    public function description(string $description): static
    {
        return $this->where('description', $description);
    }

    /**
     * Filtra pelos códigos de cliente.
     */
    public function customerCodes(int|string ...$ids): static
    {
        return $this->where('clientCode', implode(',', $ids));
    }

    /**
     * Filtra pelos códigos de grupo de clientes.
     */
    public function customerGroupCodes(int|string ...$ids): static
    {
        return $this->where('clientGroupCode', implode(',', $ids));
    }

    /**
     * Filtra pelos códigos de equipamento.
     */
    public function equipmentCodes(int|string ...$ids): static
    {
        return $this->where('equipmentCode', implode(',', $ids));
    }

    /**
     * Filtra pelas palavras-chave.
     */
    public function keywordCodes(int|string ...$ids): static
    {
        return $this->where('keywordCode', implode(',', $ids));
    }

    /**
     * Filtra por CPF ou CNPJ do cliente.
     */
    public function document(string $document): static
    {
        return $this->where('cpfCnpj', $document);
    }

    /**
     * Filtra pelo status (GUID).
     */
    public function statusId(string $statusId): static
    {
        return $this->where('statusId', $statusId);
    }

    /**
     * Filtra pelo período de execução.
     */
    public function scheduledBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('startDateDuration', $this->date($from))->where('endDateDuration', $this->date($to));
    }

    /**
     * Filtra pelo período da última alteração.
     */
    public function updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('startDateLastUpdate', $this->date($from))->where('endDateLastUpdate', $this->date($to));
    }
}
