<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Categorias financeiras.
 */
class FinancialCategoryQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/financialcategories');
    }

    /**
     * Filtra as categorias de receita, incluídas as de tipo misto.
     */
    public function revenue(): static
    {
        return $this->where('categoryType', 0);
    }

    /**
     * Filtra as categorias de despesa, incluídas as de tipo misto.
     */
    public function expense(): static
    {
        return $this->where('categoryType', 1);
    }

    /**
     * Filtra pelo texto contido na descrição.
     */
    public function description(string $description): static
    {
        return $this->where('description', $description);
    }
}
