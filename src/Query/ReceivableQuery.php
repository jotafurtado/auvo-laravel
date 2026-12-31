<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Enums\AccountStatus;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\ReplacesRecords;

/**
 * Contas a receber.
 */
class ReceivableQuery extends QueryBuilder
{
    use CreatesRecords, ReplacesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/receivables');
    }

    /**
     * Filtra pela situação.
     */
    public function status(AccountStatus|int $status): static
    {
        return $this->where('status', $status instanceof AccountStatus ? $status->value : $status);
    }

    /**
     * Filtra pelo cliente.
     */
    public function customerId(int $customerId): static
    {
        return $this->where('customerId', $customerId);
    }

    /**
     * Filtra pela conta bancária (GUID).
     */
    public function bankAccountId(string $bankAccountId): static
    {
        return $this->where('bankAccountId', $bankAccountId);
    }

    /**
     * Filtra pela categoria financeira (GUID).
     */
    public function financialCategoryId(string $financialCategoryId): static
    {
        return $this->where('financialCategoryId', $financialCategoryId);
    }

    /**
     * Filtra pelo centro de custo (GUID), direto ou no rateio.
     */
    public function costCenterId(string $costCenterId): static
    {
        return $this->where('costCenterId', $costCenterId);
    }

    /**
     * Filtra as contas recorrentes.
     */
    public function recurrent(bool $recurrent = true): static
    {
        return $this->where('isRecurrent', $recurrent);
    }

    /**
     * Filtra pelo período de vencimento.
     */
    public function dueBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('dueDateFrom', $this->date($from))->where('dueDateTo', $this->date($to));
    }

    /**
     * Filtra pelo período de competência.
     */
    public function competencyBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('competencyDateFrom', $this->date($from))->where('competencyDateTo', $this->date($to));
    }

    /**
     * Filtra pelo período de recebimento.
     */
    public function paidBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->where('paidDateFrom', $this->date($from))->where('paidDateTo', $this->date($to));
    }

    /**
     * Filtra pela forma de pagamento (GUID).
     */
    public function paymentMethodId(string $paymentMethodId): static
    {
        return $this->where('paymentMethodId', $paymentMethodId);
    }

    /**
     * Filtra pela origem: "manual", "invoice" ou "contract".
     */
    public function origin(string $origin): static
    {
        return $this->where('origin', $origin);
    }

    /**
     * Filtra as contas sem categoria financeira.
     */
    public function withoutCategory(bool $without = true): static
    {
        return $this->where('withoutCategory', $without);
    }

    /**
     * Filtra as contas sem centro de custo.
     */
    public function withoutCostCenter(bool $without = true): static
    {
        return $this->where('withoutCostCenter', $without);
    }
}
