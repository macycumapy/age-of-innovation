<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Builders\HostingSubscriptionBuilder;
use Carbon\CarbonImmutable;
use Database\Factories\HostingSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $billing_wallet_id
 * @property int $price_minor
 * @property int $billing_day
 * @property CarbonImmutable $paid_until
 * @property bool $auto_renews
 * @method static HostingSubscriptionBuilder query()
 */
#[Fillable(['price_minor', 'billing_day', 'paid_until', 'auto_renews'])]
#[UseEloquentBuilder(HostingSubscriptionBuilder::class)]
final class HostingSubscription extends Model
{
    /** @use HasFactory<HostingSubscriptionFactory> */
    use HasFactory;

    protected $attributes = ['auto_renews' => true];

    public function isActiveAt(CarbonImmutable $time): bool
    {
        return $this->renewalDate()->isAfter($time);
    }

    public function renewalDate(): CarbonImmutable
    {
        $midnight = $this->paid_until->startOfDay();

        return $this->paid_until->equalTo($midnight) ? $midnight : $midnight->addDay();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['paid_until' => 'immutable_datetime', 'auto_renews' => 'boolean'];
    }
}
