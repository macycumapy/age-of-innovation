<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Models\BillingEntry;
use App\Models\BillingWallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;

/** @extends Builder<BillingEntry> */
final class BillingEntryBuilder extends Builder
{
    /** @return Paginator<int, BillingEntry> */
    public function paginateHistoryFor(BillingWallet $wallet): Paginator
    {
        return $this->forWallet($wallet)->latest('id')->simplePaginate(20);
    }

    public function hasEntry(BillingWallet $wallet, BillingEntryType $type, string $reference): bool
    {
        return $this->forWallet($wallet)
            ->where('type', $type)
            ->where('reference', $reference)
            ->first(['id']) !== null;
    }

    private function forWallet(BillingWallet $wallet): self
    {
        return $this->where('billing_wallet_id', $wallet->id);
    }
}
