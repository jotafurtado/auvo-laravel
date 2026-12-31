<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByPeriod;
use Jcf\Auvo\Query\Concerns\ReplacesRecords;

/**
 * Faturas.
 */
class InvoiceQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, FiltersByPeriod, ReplacesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/invoices');
    }

    /**
     * Filtra pelo cliente.
     */
    public function customerId(int $customerId): static
    {
        return $this->where('customerId', $customerId);
    }

    /**
     * Filtra pela situação, como 1 (rascunho) ou 2 (aguardando pagamento).
     */
    public function status(int $status): static
    {
        return $this->where('status', $status);
    }
}
