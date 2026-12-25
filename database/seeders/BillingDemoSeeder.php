<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Billing\Actions\TopUpWalletAction;
use App\Models\User;
use Illuminate\Database\Seeder;

final class BillingDemoSeeder extends Seeder
{
    public function run(TopUpWalletAction $topUp): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $email = 'billing-demo@example.test';
        $user = User::query()->where('email', $email)->first()
            ?? User::factory()->create(['email' => $email, 'name' => 'Billing Demo']);
        $monthlyPrice = config()->integer('billing.monthly_price_minor');

        $topUp->execute($user, $monthlyPrice, '8442d770-ffea-431e-9ec2-beef1fb8618f');
        $topUp->execute($user, $monthlyPrice, '0cae7896-897e-4470-a790-4a80c81ae56e');
    }
}
