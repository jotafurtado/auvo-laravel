<?php

namespace Jcf\Auvo\Query\Concerns;

use DateTimeInterface;

trait FiltersByPeriod
{
    /**
     * Filtra pelo período, com as duas datas incluídas.
     */
    public function period(DateTimeInterface|string $startDate, DateTimeInterface|string $endDate): static
    {
        return $this->where('startDate', $this->date($startDate))->where('endDate', $this->date($endDate));
    }
}
