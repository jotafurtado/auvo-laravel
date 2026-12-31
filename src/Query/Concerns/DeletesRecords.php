<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait DeletesRecords
{
    /**
     * Exclui o registro selecionado por `find()` (DELETE).
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function delete(): array
    {
        return $this->client->send('DELETE', $this->resourceUri());
    }
}
