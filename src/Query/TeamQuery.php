<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;

/**
 * Equipes.
 */
class TeamQuery extends QueryBuilder
{
    use CreatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/teams');
    }

    /**
     * Filtra pelo ID.
     */
    public function id(int $id): static
    {
        return $this->where('id', $id);
    }

    /**
     * Filtra pelo nome, que a API chama de `description`.
     */
    public function name(string $name): static
    {
        return $this->where('description', $name);
    }

    /**
     * Consulta os participantes de uma equipe.
     *
     * A API responde HTTP 400 quando a equipe não tem ninguém.
     */
    public function members(int $teamId): ResourceQuery
    {
        return new ResourceQuery($this->client, "{$this->endpoint}/{$teamId}/users");
    }
}
