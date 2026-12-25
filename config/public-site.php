<?php

declare(strict_types=1);

$supportEmail = trim((string) env('PUBLIC_SUPPORT_EMAIL', 'kopperphild@gmail.com'));

$seller = [
    'name' => trim((string) env('PUBLIC_SELLER_NAME', '')),
    'inn' => trim((string) env('PUBLIC_SELLER_INN', '')),
    'city' => trim((string) env('PUBLIC_SELLER_CITY', '')),
    'phone' => trim((string) env('PUBLIC_SELLER_PHONE', '')),
];

return [
    'support_email' => $supportEmail,
    'seller' => env('PUBLIC_LEGAL_PUBLISHED', false) && $supportEmail !== '' && ! in_array('', $seller, true)
        ? $seller
        : null,
];
