<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByDescription;

/**
 * Grupos de clientes. A API devolve todos de uma vez, sem paginar.
 */
class CustomerGroupQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, FiltersByDescription;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/customergroups');
    }

    /**
     * Consulta os clientes de um grupo.
     */
    public function customers(int $groupId): ResourceQuery
    {
        return new ResourceQuery($this->client, "{$this->endpoint}/{$groupId}/clients");
    }
}
