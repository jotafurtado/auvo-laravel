<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByPeriod;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;

/**
 * Chamados.
 *
 * A listagem exige `period()` ou `updatedBetween()`: sem período, a API responde HTTP 400.
 */
class TicketQuery extends QueryBuilder
{
    use CreatesRecords, FiltersByPeriod, UpdatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/tickets');
    }

    /**
     * Filtra por um ou mais chamados.
     */
    public function ids(int|string ...$ids): static
    {
        return $this->where('ids', implode(',', $ids));
    }

    /**
     * Filtra por um ou mais status. Veja `statuses()`.
     */
    public function statusIds(int|string ...$ids): static
    {
        return $this->where('statusIds', implode(',', $ids));
    }

    /**
     * Filtra pelos responsáveis.
     */
    public function responsibleUserIds(int|string ...$ids): static
    {
        return $this->where('responsableUsersIds', implode(',', $ids));
    }

    /**
     * Filtra por quem abriu o chamado.
     */
    public function openedByUserIds(int|string ...$ids): static
    {
        return $this->where('openingResponsableUsersId', implode(',', $ids));
    }

    /**
     * Filtra pelas equipes.
     */
    public function teamIds(int|string ...$ids): static
    {
        return $this->where('teamIds', implode(',', $ids));
    }

    /**
     * Filtra pelas prioridades.
     */
    public function priorities(int|string ...$ids): static
    {
        return $this->where('priorities', implode(',', $ids));
    }

    /**
     * Filtra pelo cliente.
     */
    public function customerId(int $customerId): static
    {
        return $this->where('customerId', $customerId);
    }

    /**
     * Filtra pelo grupo de clientes.
     */
    public function customerGroupId(int $customerGroupId): static
    {
        return $this->where('customerGroupId', $customerGroupId);
    }

    /**
     * Filtra pelo ID externo.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }

    /**
     * Filtra pelo período da última alteração.
     */
    public function updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('startDateLastUpdate', $this->date($from))->where('endDateLastUpdate', $this->date($to));
    }

    /**
     * Inclui dados relacionados na resposta: "tasks", "interactions", "modifications", "customFields" e "statusChanges".
     */
    public function with(string ...$relations): static
    {
        foreach ($relations as $relation) {
            $this->where('search'.ucfirst($relation), true);
        }

        return $this;
    }

    /**
     * Consulta os status de chamado da conta.
     */
    public function statuses(): ResourceQuery
    {
        return new ResourceQuery($this->client, "{$this->endpoint}/status");
    }

    /**
     * Consulta os tipos de solicitação da conta.
     */
    public function requestTypes(): ResourceQuery
    {
        return new ResourceQuery($this->client, "{$this->endpoint}/request-type");
    }
}
