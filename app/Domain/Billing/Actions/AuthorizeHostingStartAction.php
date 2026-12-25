<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Models\BillingWallet;
use App\Models\HostingSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

final class AuthorizeHostingStartAction
{
    public function __construct(private UpsertBillingWalletAction $upsertWallet)
    {
    }

    /** The game start and trial usage are committed in the same transaction. */
    public function execute(User $user): void
    {
        $this->upsertWallet->execute($user);
        $wallet = BillingWallet::query()->lockForUser($user);
        $now = Date::now();
        $subscription = HostingSubscription::query()->lockForWallet($wallet);
        if ($subscription?->isActiveAt($now)) {
            return;
        }

        if ($wallet->trial_used_at !== null) {
            throw ValidationException::withMessages(['billing' => 'Для запуска новой партии нужна подписка организатора.']);
        }

        $wallet->update(['trial_used_at' => $now]);
    }
}
