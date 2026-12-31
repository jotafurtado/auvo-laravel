<?php

namespace Jcf\Auvo\Facades;

use Illuminate\Support\Facades\Facade;
use Jcf\Auvo\Auth\AuthManager;
use Jcf\Auvo\Http\Client;

/**
 * @method static \Jcf\Auvo\Query\UserQuery users()
 * @method static \Jcf\Auvo\Query\TaskQuery tasks()
 * @method static \Jcf\Auvo\Query\CustomerQuery customers()
 * @method static \Jcf\Auvo\Query\CustomerGroupQuery customerGroups()
 * @method static \Jcf\Auvo\Query\TeamQuery teams()
 * @method static \Jcf\Auvo\Query\TaskTypeQuery taskTypes()
 * @method static \Jcf\Auvo\Query\QuestionnaireQuery questionnaires()
 * @method static \Jcf\Auvo\Query\TicketQuery tickets()
 * @method static \Jcf\Auvo\Query\ServiceOrderQuery serviceOrders()
 * @method static \Jcf\Auvo\Query\SatisfactionSurveyQuery satisfactionSurveys()
 * @method static \Jcf\Auvo\Query\GpsQuery gps()
 * @method static \Jcf\Auvo\Query\EquipmentQuery equipments()
 * @method static \Jcf\Auvo\Query\EquipmentCategoryQuery equipmentCategories()
 * @method static \Jcf\Auvo\Query\ProductQuery products()
 * @method static \Jcf\Auvo\Query\ProductCategoryQuery productCategories()
 * @method static \Jcf\Auvo\Query\ServiceQuery services()
 * @method static \Jcf\Auvo\Query\AdditionalCostQuery additionalCosts()
 * @method static \Jcf\Auvo\Query\KeywordQuery keywords()
 * @method static \Jcf\Auvo\Query\SegmentQuery segments()
 * @method static \Jcf\Auvo\Query\ExpenseQuery expenses()
 * @method static \Jcf\Auvo\Query\ExpenseTypeQuery expenseTypes()
 * @method static \Jcf\Auvo\Query\QuotationQuery quotations()
 * @method static \Jcf\Auvo\Query\InvoiceQuery invoices()
 * @method static \Jcf\Auvo\Query\ReceivableQuery receivables()
 * @method static \Jcf\Auvo\Query\PayableQuery payables()
 * @method static \Jcf\Auvo\Query\FinancialCategoryQuery financialCategories()
 * @method static \Jcf\Auvo\Query\PaymentMethodQuery paymentMethods()
 * @method static \Jcf\Auvo\Query\CostCenterQuery costCenters()
 * @method static \Jcf\Auvo\Query\SupplierQuery suppliers()
 * @method static \Jcf\Auvo\Query\BankAccountQuery bankAccounts()
 * @method static \Jcf\Auvo\Query\WebhookQuery webhooks()
 * @method static \Jcf\Auvo\Query\ResourceQuery resource(string $endpoint)
 * @method static \Illuminate\Http\Client\PendingRequest getHttpClient()
 * @method static \Jcf\Auvo\Auth\AuthManager getAuthManager()
 * @method static array<array-key, mixed> get(string $uri, array<string, mixed> $query = [])
 * @method static array<array-key, mixed> send(string $method, string $uri, array<array-key, mixed> $data = [])
 *
 * @see Client
 */
class Auvo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'auvo';
    }

    /**
     * Obtém o gerenciador de autenticação.
     */
    public static function auth(): AuthManager
    {
        return static::getFacadeRoot()->getAuthManager();
    }
}
