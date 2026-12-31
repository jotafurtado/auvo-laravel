<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\ReplacesRecords;

/**
 * Custos adicionais. A API não oferece filtros.
 */
class AdditionalCostQuery extends QueryBuilder
{
    use CreatesRecords, ReplacesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/additionalcosts');
    }
}
