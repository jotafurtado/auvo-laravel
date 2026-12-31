<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByDescription;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;

/**
 * Categorias de equipamento.
 */
class EquipmentCategoryQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, FiltersByDescription, UpdatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/equipmentcategories');
    }

    /**
     * Filtra pelo ID externo.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }
}
