<?php

namespace Jcf\Auvo\Query\Concerns;

trait FiltersByDescription
{
    /**
     * Filtra pelo ID.
     */
    public function id(int $id): static
    {
        return $this->where('id', $id);
    }

    /**
     * Filtra pela descrição, que é o nome do registro na Auvo.
     */
    public function description(string $description): static
    {
        return $this->where('description', $description);
    }
}
