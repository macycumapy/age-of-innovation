<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Models\BillingWallet;

final class RecordBillingEntryAction
{
    /** The caller holds the wallet lock for both writes. */
    public function execute(BillingWallet $wallet, BillingEntryType $type, int $amount, string $reference): void
    {
        $wallet->entries()->create([
            'type' => $type,
            'amount_minor' => $amount,
            'reference' => $reference,
        ]);
        $wallet->balance_minor += $amount;
        $wallet->save();
    }
}
