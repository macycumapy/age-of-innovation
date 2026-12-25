<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Actions\RecordBillingEntryAction;
use App\Domain\Billing\Enums\BillingEntryType;
use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class HostingSubscriptionLifecycle
{
    public function __construct(private RecordBillingEntryAction $recordEntry)
    {
    }

    /** The caller holds the wallet lock and has validated the confirmed price. */
    public function start(BillingWallet $wallet, int $amount, string $requestId, CarbonImmutable $now): void
    {
        if ($wallet->balance_minor < $amount) {
            throw ValidationException::withMessages(['billing' => 'Пополните баланс, чтобы подключить подписку.']);
        }

        $this->recordEntry->execute($wallet, BillingEntryType::HostingActivation, -$amount, $requestId);
        $wallet->hostingSubscription()->updateOrCreate([], [
            'price_minor' => $amount,
            'billing_day' => $now->day,
            'paid_until' => $now->addMonthNoOverflow()->startOfDay(),
            'auto_renews' => true,
        ]);
    }

    public function canRenew(BillingWallet $wallet, HostingSubscription $subscription, CarbonImmutable $now): bool
    {
        return $subscription->auto_renews
            && $wallet->balance_minor >= $subscription->price_minor
            && $this->nextPeriodEnd($subscription)->isAfter($now);
    }

    public function isAwaitingRenewal(?BillingWallet $wallet, CarbonImmutable $now): bool
    {
        $subscription = $wallet?->hostingSubscription;

        return $wallet !== null && $subscription !== null
            && ! $subscription->isActiveAt($now)
            && $this->canRenew($wallet, $subscription, $now);
    }

    public function nextPeriodEnd(HostingSubscription $subscription): CarbonImmutable
    {
        $nextMonth = $subscription->paid_until->addMonthNoOverflow();

        return $nextMonth->day(min($subscription->billing_day, $nextMonth->daysInMonth))->startOfDay();
    }
}
