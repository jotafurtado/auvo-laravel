<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;

/**
 * Pesquisas de satisfação.
 *
 * A listagem exige `taskIds()`: sem tarefas, a API responde HTTP 400.
 */
class SatisfactionSurveyQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/satisfactionsurveys');
    }

    /**
     * Filtra pelas tarefas.
     *
     * @param  list<int>  $taskIds
     */
    public function taskIds(array $taskIds): static
    {
        return $this->where('taskId', $taskIds);
    }

    /**
     * Filtra pelo e-mail de quem respondeu.
     */
    public function email(string $email): static
    {
        return $this->where('email', $email);
    }
}
