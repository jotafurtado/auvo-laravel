<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\FiltersByDescription;

/**
 * Formas de pagamento.
 */
class PaymentMethodQuery extends QueryBuilder
{
    use FiltersByDescription;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/paymentmethods');
    }

    /**
     * Filtra pela situação do cadastro.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }
}
