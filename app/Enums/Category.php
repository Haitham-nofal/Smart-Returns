<?php

namespace App\Enums;

enum Category: string
{
    case Returns = 'Returns';
    case Refunds = 'Refunds';
    case Reports = 'Reports';
    case Account = 'Account';
    case Integrations = 'Integrations';
    case Billing = 'Billing';
}
