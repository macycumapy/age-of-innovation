<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CancelHostingRenewalAction
{
    public function __construct(private UpsertBillingWalletAction $upsertWallet)
    {
    }

    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->upsertWallet->execute($user);
            $wallet = BillingWallet::query()->lockForUser($user);
            $subscription = HostingSubscription::query()->lockForWallet($wallet);
            $subscription?->update(['auto_renews' => false]);
        }, attempts: 3);
    }
}
