<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\BillingEntry;
use App\Models\BillingWallet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;

final class BillingOverviewResource extends JsonResource
{
    public static $wrap = null;

    /** @param Paginator<int, BillingEntry>|null $history */
    public function __construct(
        private readonly ?BillingWallet $wallet,
        private readonly ?Paginator $history,
        private readonly bool $awaitingRenewal,
        private readonly CarbonImmutable $now,
    ) {
        parent::__construct($wallet);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $wallet = $this->wallet;
        $history = $this->history;
        $subscription = $wallet?->hostingSubscription;

        return [
            'currency' => config()->string('billing.currency'),
            'priceMinor' => config()->integer('billing.monthly_price_minor'),
            'balanceMinor' => $wallet->balance_minor ?? 0,
            'trialUsed' => $wallet?->trial_used_at !== null,
            'paidUntil' => $subscription?->renewalDate()->toDateString(),
            'active' => $subscription?->isActiveAt($this->now) ?? false,
            'awaitingRenewal' => $this->awaitingRenewal,
            'autoRenews' => $subscription->auto_renews ?? false,
            'renewalPriceMinor' => $subscription?->price_minor,
            'firstRenewalDate' => $this->now->addMonthNoOverflow()->toDateString(),
            'topUpRequestId' => (string) Str::uuid(),
            'activationRequestId' => (string) Str::uuid(),
            'history' => $history?->getCollection()->map(static fn (BillingEntry $entry): array => [
                'id' => $entry->id,
                'type' => $entry->type->value,
                'amountMinor' => $entry->amount_minor,
                'createdAt' => $entry->created_at->toIso8601String(),
            ])->all() ?? [],
            'previousPage' => $history !== null && $history->currentPage() > 1 ? $history->currentPage() - 1 : null,
            'nextPage' => $history?->hasMorePages() ? $history->currentPage() + 1 : null,
        ];
    }
}
