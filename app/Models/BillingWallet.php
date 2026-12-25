<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Builders\BillingWalletBuilder;
use Carbon\CarbonImmutable;
use Database\Factories\BillingWalletFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int $balance_minor
 * @property CarbonImmutable|null $trial_used_at
 * @property-read HostingSubscription|null $hostingSubscription
 * @method static BillingWalletBuilder query()
 */
#[Fillable(['user_id', 'balance_minor', 'trial_used_at'])]
#[UseEloquentBuilder(BillingWalletBuilder::class)]
final class BillingWallet extends Model
{
    /** @use HasFactory<BillingWalletFactory> */
    use HasFactory;

    protected $attributes = ['balance_minor' => 0];

    /** @return HasMany<BillingEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(BillingEntry::class);
    }

    /** @return HasOne<HostingSubscription, $this> */
    public function hostingSubscription(): HasOne
    {
        return $this->hasOne(HostingSubscription::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['trial_used_at' => 'immutable_datetime'];
    }
}
