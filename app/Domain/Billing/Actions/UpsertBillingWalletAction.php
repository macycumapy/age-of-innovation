<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Models\BillingWallet;
use App\Models\User;

final class UpsertBillingWalletAction
{
    public function execute(User $user): void
    {
        BillingWallet::query()->upsert([['user_id' => $user->id]], ['user_id'], ['user_id']);
    }
}
