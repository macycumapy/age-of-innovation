<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class BillingAmountRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'uuid'],
            'paid_until' => ['nullable', 'date'],
            'activate_subscription' => ['sometimes', 'boolean'],
        ];
    }
}
