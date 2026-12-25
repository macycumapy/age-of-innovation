<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Actions\RenewHostingSubscriptionAction;
use App\Models\HostingSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;

final class RenewHostingSubscriptionsCommand extends Command
{
    protected $signature = 'billing:renew-hosting';

    protected $description = 'Renew due hosting subscriptions';

    public function handle(RenewHostingSubscriptionAction $renew): int
    {
        $now = Date::now()->startOfDay();
        HostingSubscription::query()
            ->dueForRenewal($now)
            ->eachById(function (HostingSubscription $subscription) use ($renew, $now): void {
                $renew->execute($subscription->billing_wallet_id, $now);
            }, count: 100);

        return self::SUCCESS;
    }
}
