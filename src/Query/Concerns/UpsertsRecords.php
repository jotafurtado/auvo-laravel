<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait UpsertsRecords
{
    /**
     * Atualiza o registro com o `id` ou `externalId` informado, ou cria um novo (PUT).
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function upsert(array $data = []): array
    {
        return $this->client->send('PUT', $this->endpoint, $data !== [] ? $data : $this->data);
    }
}
