<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Centros de custo.
 */
class CostCenterQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/costcenters');
    }

    /**
     * Filtra pelo texto contido na descrição.
     */
    public function description(string $description): static
    {
        return $this->where('description', $description);
    }

    /**
     * Filtra pelo código exato.
     */
    public function code(string $code): static
    {
        return $this->where('code', $code);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }
}
