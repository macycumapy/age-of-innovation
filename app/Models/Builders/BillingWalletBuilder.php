<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Models\BillingWallet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;

/** @extends Builder<BillingWallet> */
final class BillingWalletBuilder extends Builder
{
    public function forUser(User $user): self
    {
        return $this->where('user_id', $user->id);
    }

    public function overviewFor(User $user): self
    {
        return $this->forUser($user)->with('hostingSubscription');
    }

    /** A paid period ending during a day grants access through that day. */
    public function requiresSubscription(User $user, ?CarbonImmutable $now = null): bool
    {
        $today = ($now ?? Date::now())->startOfDay();

        return $this->forUser($user)
            ->whereNotNull('trial_used_at')
            ->whereDoesntHave('hostingSubscription', static fn (Builder $subscriptions): Builder => $subscriptions
                ->where('paid_until', '>', $today))
            ->exists();
    }

    public function lockForUser(User $user): BillingWallet
    {
        return $this->forUser($user)->lockForUpdate()->firstOrFail();
    }
}
