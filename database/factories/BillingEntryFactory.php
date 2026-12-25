<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Models\BillingEntry;
use App\Models\BillingWallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<BillingEntry> */
final class BillingEntryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'billing_wallet_id' => BillingWallet::factory(),
            'type' => BillingEntryType::TestTopUp,
            'amount_minor' => 30_000,
            'reference' => (string) Str::uuid(),
        ];
    }
}
