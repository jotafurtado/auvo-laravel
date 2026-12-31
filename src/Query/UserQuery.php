<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Enums\UserType;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Colaboradores.
 */
class UserQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/users');
    }

    /**
     * Filtra pelo tipo de colaborador.
     */
    public function userType(UserType|int $userType): static
    {
        return $this->where('userType', $userType instanceof UserType ? $userType->value : $userType);
    }

    /**
     * Filtra pelo nome.
     */
    public function name(string $name): static
    {
        return $this->where('name', $name);
    }

    /**
     * Filtra pelo telefone, só com números.
     */
    public function phoneNumber(string $phoneNumber): static
    {
        return $this->where('smartPhoneNumber', $phoneNumber);
    }

    /**
     * Filtra por um ou mais IDs externos.
     */
    public function externalId(int|string ...$ids): static
    {
        return $this->where('externalId', implode(',', $ids));
    }
}
