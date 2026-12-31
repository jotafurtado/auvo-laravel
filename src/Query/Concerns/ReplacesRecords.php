<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait ReplacesRecords
{
    /**
     * Altera o registro selecionado por `find()` (PUT).
     *
     * Este recurso não aceita PATCH: envie os campos obrigatórios mesmo que não mudem.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function update(array $data = []): array
    {
        return $this->client->send('PUT', $this->resourceUri(), $data !== [] ? $data : $this->data);
    }
}
