<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Contas bancárias.
 */
class BankAccountQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/bankaccounts');
    }

    /**
     * Filtra pelo texto contido no nome.
     */
    public function name(string $name): static
    {
        return $this->where('name', $name);
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }
}
