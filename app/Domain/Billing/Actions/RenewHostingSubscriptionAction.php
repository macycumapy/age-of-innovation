<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Domain\Billing\Services\HostingSubscriptionLifecycle;
use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class RenewHostingSubscriptionAction
{
    public function __construct(
        private RecordBillingEntryAction $recordEntry,
        private HostingSubscriptionLifecycle $subscriptions,
    ) {
    }

    public function execute(int $walletId, CarbonImmutable $now): void
    {
        DB::transaction(function () use ($walletId, $now): void {
            $wallet = BillingWallet::query()->lockForUpdate()->find($walletId);
            if ($wallet === null) {
                return;
            }

            $subscription = HostingSubscription::query()->lockForWallet($wallet);
            if ($subscription === null || ! $subscription->auto_renews || $subscription->isActiveAt($now)) {
                return;
            }

            if (! $this->subscriptions->canRenew($wallet, $subscription, $now)) {
                $subscription->update(['auto_renews' => false]);

                return;
            }

            $this->recordEntry->execute(
                $wallet,
                BillingEntryType::HostingRenewal,
                -$subscription->price_minor,
                $subscription->renewalDate()->toDateString(),
            );
            $subscription->update(['paid_until' => $this->subscriptions->nextPeriodEnd($subscription)]);
        }, attempts: 3);
    }
}
