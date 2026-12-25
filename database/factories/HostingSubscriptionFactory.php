<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/** @extends Factory<HostingSubscription> */
final class HostingSubscriptionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $today = Date::now();

        return [
            'billing_wallet_id' => BillingWallet::factory(),
            'price_minor' => 30_000,
            'billing_day' => $today->day,
            'paid_until' => $today->addMonthNoOverflow()->startOfDay(),
        ];
    }
}
