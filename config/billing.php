<?php

declare(strict_types=1);

return [
    'monthly_price_minor' => max(1, (int) env('BILLING_MONTHLY_PRICE_MINOR', 49_900)),
    'currency' => 'RUB',
];
