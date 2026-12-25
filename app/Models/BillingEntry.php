<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Models\Builders\BillingEntryBuilder;
use Carbon\CarbonImmutable;
use Database\Factories\BillingEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $billing_wallet_id
 * @property BillingEntryType $type
 * @property int $amount_minor
 * @property string $reference
 * @property CarbonImmutable $created_at
 * @method static BillingEntryBuilder query()
 */
#[Fillable(['type', 'amount_minor', 'reference'])]
#[UseEloquentBuilder(BillingEntryBuilder::class)]
final class BillingEntry extends Model
{
    /** @use HasFactory<BillingEntryFactory> */
    use HasFactory;

    /** @return array<string, class-string> */
    protected function casts(): array
    {
        return ['type' => BillingEntryType::class];
    }
}
