<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Fornecedores.
 */
class SupplierQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/suppliers');
    }

    /**
     * Filtra pelo texto contido no nome.
     */
    public function name(string $name): static
    {
        return $this->where('name', $name);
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
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }
}
