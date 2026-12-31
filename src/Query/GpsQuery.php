<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Http\Client;

/**
 * Posições de GPS dos colaboradores.
 */
class GpsQuery extends QueryBuilder
{
    public function __construct(Client $client)
    {
        parent::__construct($client, '/gps');
    }

    /**
     * Filtra pelo colaborador.
     */
    public function userId(int $userId): static
    {
        return $this->where('userId', $userId);
    }

    /**
     * Filtra pelo dia.
     */
    public function onDate(DateTimeInterface|string $date): static
    {
        return $this->where('date', $this->date($date));
    }

    /**
     * Traz só a última posição conhecida de cada colaborador.
     */
    public function lastKnownPosition(): static
    {
        return $this->where('getLastKnowPosition', true);
    }

    /**
     * Esta rota responde em PascalCase, ao contrário das demais e da documentação oficial.
     */
    public function normalize(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            $normalized[is_string($key) ? lcfirst($key) : $key] = is_array($value) ? $this->normalize($value) : $value;
        }

        return $normalized;
    }
}
