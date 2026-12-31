<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait CreatesRecords
{
    /**
     * Cria um registro (POST).
     *
     * A requisição não é repetida em caso de falha. Para reenviar com segurança,
     * informe `externalId` e consulte por ele antes, ou use `upsert()`.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function create(array $data = []): array
    {
        return $this->client->send('POST', $this->endpoint, $data !== [] ? $data : $this->data);
    }
}
