<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** @extends Builder<HostingSubscription> */
final class HostingSubscriptionBuilder extends Builder
{
    public function dueForRenewal(CarbonImmutable $day): self
    {
        return $this->where('auto_renews', true)->where('paid_until', '<=', $day);
    }

    public function lockForWallet(BillingWallet $wallet): ?HostingSubscription
    {
        return $this->where('billing_wallet_id', $wallet->id)->lockForUpdate()->first();
    }
}
