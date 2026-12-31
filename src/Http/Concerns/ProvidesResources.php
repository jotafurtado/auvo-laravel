<?php

namespace Jcf\Auvo\Http\Concerns;

use Jcf\Auvo\Query\AdditionalCostQuery;
use Jcf\Auvo\Query\BankAccountQuery;
use Jcf\Auvo\Query\CostCenterQuery;
use Jcf\Auvo\Query\CustomerGroupQuery;
use Jcf\Auvo\Query\CustomerQuery;
use Jcf\Auvo\Query\EquipmentCategoryQuery;
use Jcf\Auvo\Query\EquipmentQuery;
use Jcf\Auvo\Query\ExpenseQuery;
use Jcf\Auvo\Query\ExpenseTypeQuery;
use Jcf\Auvo\Query\FinancialCategoryQuery;
use Jcf\Auvo\Query\GpsQuery;
use Jcf\Auvo\Query\InvoiceQuery;
use Jcf\Auvo\Query\KeywordQuery;
use Jcf\Auvo\Query\PayableQuery;
use Jcf\Auvo\Query\PaymentMethodQuery;
use Jcf\Auvo\Query\ProductCategoryQuery;
use Jcf\Auvo\Query\ProductQuery;
use Jcf\Auvo\Query\QuestionnaireQuery;
use Jcf\Auvo\Query\QuotationQuery;
use Jcf\Auvo\Query\ReceivableQuery;
use Jcf\Auvo\Query\ResourceQuery;
use Jcf\Auvo\Query\SatisfactionSurveyQuery;
use Jcf\Auvo\Query\SegmentQuery;
use Jcf\Auvo\Query\ServiceOrderQuery;
use Jcf\Auvo\Query\ServiceQuery;
use Jcf\Auvo\Query\SupplierQuery;
use Jcf\Auvo\Query\TaskQuery;
use Jcf\Auvo\Query\TaskTypeQuery;
use Jcf\Auvo\Query\TeamQuery;
use Jcf\Auvo\Query\TicketQuery;
use Jcf\Auvo\Query\UserQuery;
use Jcf\Auvo\Query\WebhookQuery;

/**
 * Um método por recurso da API Auvo v2.
 */
trait ProvidesResources
{
    public function users(): UserQuery
    {
        return new UserQuery($this);
    }

    public function tasks(): TaskQuery
    {
        return new TaskQuery($this);
    }

    public function customers(): CustomerQuery
    {
        return new CustomerQuery($this);
    }

    public function customerGroups(): CustomerGroupQuery
    {
        return new CustomerGroupQuery($this);
    }

    public function teams(): TeamQuery
    {
        return new TeamQuery($this);
    }

    public function taskTypes(): TaskTypeQuery
    {
        return new TaskTypeQuery($this);
    }

    public function questionnaires(): QuestionnaireQuery
    {
        return new QuestionnaireQuery($this);
    }

    public function tickets(): TicketQuery
    {
        return new TicketQuery($this);
    }

    public function serviceOrders(): ServiceOrderQuery
    {
        return new ServiceOrderQuery($this);
    }

    public function satisfactionSurveys(): SatisfactionSurveyQuery
    {
        return new SatisfactionSurveyQuery($this);
    }

    public function gps(): GpsQuery
    {
        return new GpsQuery($this);
    }

    public function equipments(): EquipmentQuery
    {
        return new EquipmentQuery($this);
    }

    public function equipmentCategories(): EquipmentCategoryQuery
    {
        return new EquipmentCategoryQuery($this);
    }

    public function products(): ProductQuery
    {
        return new ProductQuery($this);
    }

    public function productCategories(): ProductCategoryQuery
    {
        return new ProductCategoryQuery($this);
    }

    public function services(): ServiceQuery
    {
        return new ServiceQuery($this);
    }

    public function additionalCosts(): AdditionalCostQuery
    {
        return new AdditionalCostQuery($this);
    }

    public function keywords(): KeywordQuery
    {
        return new KeywordQuery($this);
    }

    public function segments(): SegmentQuery
    {
        return new SegmentQuery($this);
    }

    public function expenses(): ExpenseQuery
    {
        return new ExpenseQuery($this);
    }

    public function expenseTypes(): ExpenseTypeQuery
    {
        return new ExpenseTypeQuery($this);
    }

    public function quotations(): QuotationQuery
    {
        return new QuotationQuery($this);
    }

    public function invoices(): InvoiceQuery
    {
        return new InvoiceQuery($this);
    }

    public function receivables(): ReceivableQuery
    {
        return new ReceivableQuery($this);
    }

    public function payables(): PayableQuery
    {
        return new PayableQuery($this);
    }

    public function financialCategories(): FinancialCategoryQuery
    {
        return new FinancialCategoryQuery($this);
    }

    public function paymentMethods(): PaymentMethodQuery
    {
        return new PaymentMethodQuery($this);
    }

    public function costCenters(): CostCenterQuery
    {
        return new CostCenterQuery($this);
    }

    public function suppliers(): SupplierQuery
    {
        return new SupplierQuery($this);
    }

    public function bankAccounts(): BankAccountQuery
    {
        return new BankAccountQuery($this);
    }

    public function webhooks(): WebhookQuery
    {
        return new WebhookQuery($this);
    }

    /**
     * Consulta genérica, para rotas que o pacote ainda não cobre.
     */
    public function resource(string $endpoint): ResourceQuery
    {
        return new ResourceQuery($this, '/'.trim($endpoint, '/'));
    }
}
