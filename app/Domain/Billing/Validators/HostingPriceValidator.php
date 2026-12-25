<?php

declare(strict_types=1);

namespace App\Domain\Billing\Validators;

use Illuminate\Validation\ValidationException;

final class HostingPriceValidator
{
    public function validate(int $amount): void
    {
        if ($amount !== config()->integer('billing.monthly_price_minor')) {
            throw ValidationException::withMessages(['billing' => 'Стоимость изменилась. Обновите страницу и подтвердите новую сумму.']);
        }
    }
}
