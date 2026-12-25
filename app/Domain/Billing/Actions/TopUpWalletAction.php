<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Domain\Billing\Services\HostingSubscriptionLifecycle;
use App\Domain\Billing\Validators\HostingPriceValidator;
use App\Models\BillingEntry;
use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

final class TopUpWalletAction
{
    public function __construct(
        private UpsertBillingWalletAction $upsertWallet,
        private RecordBillingEntryAction $recordEntry,
        private HostingSubscriptionLifecycle $subscriptions,
        private HostingPriceValidator $price,
    ) {
    }

    public function execute(User $user, int $amount, string $requestId, bool $activateSubscription = false): bool
    {
        return DB::transaction(function () use ($user, $amount, $requestId, $activateSubscription): bool {
            $this->upsertWallet->execute($user);
            $wallet = BillingWallet::query()->lockForUser($user);
            if (BillingEntry::query()->lockForUpdate()->hasEntry($wallet, BillingEntryType::TestTopUp, $requestId)) {
                return $activateSubscription && BillingEntry::query()
                    ->lockForUpdate()
                    ->hasEntry($wallet, BillingEntryType::HostingActivation, $requestId);
            }

            $this->price->validate($amount);

            $now = Date::now();
            $subscription = HostingSubscription::query()->lockForWallet($wallet);
            $active = $subscription?->isActiveAt($now) ?? false;
            $shouldActivate = $activateSubscription && ! $active;
            if (! $shouldActivate && ! $active && $subscription?->auto_renews && ! $this->subscriptions->canRenew($wallet, $subscription, $now)) {
                $subscription->update(['auto_renews' => false]);
            }

            $this->recordEntry->execute($wallet, BillingEntryType::TestTopUp, $amount, $requestId);
            if ($shouldActivate) {
                $this->subscriptions->start($wallet, $amount, $requestId, $now);
            }

            return $shouldActivate;
        }, attempts: 3);
    }
}
