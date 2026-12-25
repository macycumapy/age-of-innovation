<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

enum BillingEntryType: string
{
    case TestTopUp = 'test_top_up';
    case HostingActivation = 'hosting_activation';
    case HostingRenewal = 'hosting_renewal';
}
