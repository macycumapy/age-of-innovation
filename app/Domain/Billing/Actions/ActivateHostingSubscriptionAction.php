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
use Illuminate\Validation\ValidationException;

final class ActivateHostingSubscriptionAction
{
    public function __construct(
        private UpsertBillingWalletAction $upsertWallet,
        private HostingSubscriptionLifecycle $subscriptions,
        private HostingPriceValidator $price,
    ) {
    }

    public function execute(User $user, int $amount, string $requestId, ?string $expectedPaidUntil): void
    {
        DB::transaction(function () use ($user, $amount, $requestId, $expectedPaidUntil): void {
            $this->upsertWallet->execute($user);
            $wallet = BillingWallet::query()->lockForUser($user);
            if (BillingEntry::query()->lockForUpdate()->hasEntry($wallet, BillingEntryType::HostingActivation, $requestId)) {
                return;
            }

            $this->price->validate($amount);

            $now = Date::now();
            $subscription = HostingSubscription::query()->lockForWallet($wallet);
            if ($subscription?->renewalDate()->toDateString() !== $expectedPaidUntil) {
                throw ValidationException::withMessages(['billing' => 'Статус подписки изменился. Обновите страницу.']);
            }

            if ($subscription?->isActiveAt($now)) {
                return;
            }

            if ($subscription !== null && $this->subscriptions->canRenew($wallet, $subscription, $now)) {
                throw ValidationException::withMessages(['billing' => 'Подписка ожидает автоматического продления.']);
            }

            $this->subscriptions->start($wallet, $amount, $requestId, $now);
        }, attempts: 3);
    }
}
