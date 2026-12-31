<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait UpdatesRecords
{
    /**
     * Altera campos do registro selecionado por `find()` (PATCH).
     *
     * A API exige JSON Patch. Um array de campos é convertido:
     * `['name' => 'Novo']` vira `[{"op":"replace","path":"/name","value":"Novo"}]`.
     * Uma lista de operações já pronta é enviada como está.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function update(array $data = []): array
    {
        $uri = $this->resourceUri();
        $data = $data !== [] ? $data : $this->data;

        if ($data === []) {
            throw new AuvoException('Informe ao menos um campo para atualização.');
        }

        return $this->client->send('PATCH', $uri, $this->toJsonPatch($data));
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<mixed>
     */
    protected function toJsonPatch(array $data): array
    {
        if (array_is_list($data)) {
            return $data;
        }

        return array_map(
            fn (string|int $field, mixed $value): array => ['op' => 'replace', 'path' => '/'.ltrim((string) $field, '/'), 'value' => $value],
            array_keys($data),
            $data,
        );
    }
}
