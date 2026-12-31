<?php

namespace Jcf\Auvo\Enums;

/**
 * Situação de contas a receber e a pagar.
 */
enum AccountStatus: int
{
    case WaitingPayment = 0;
    case Overdue = 1;
    case Paid = 2;
    case PartiallyPaid = 4;
}
