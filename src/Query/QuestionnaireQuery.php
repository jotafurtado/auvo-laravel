<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Questionários.
 */
class QuestionnaireQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/questionnaires');
    }

    /**
     * Filtra pelo ID.
     */
    public function id(int $id): static
    {
        return $this->where('id', $id);
    }

    /**
     * Filtra pelos questionários ligados às tarefas.
     *
     * @param  list<int>  $taskIds
     */
    public function taskIds(array $taskIds): static
    {
        return $this->where('taskIds', $taskIds);
    }
}
