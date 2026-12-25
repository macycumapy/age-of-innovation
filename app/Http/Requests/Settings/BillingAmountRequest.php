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

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Укажите сумму.',
            'amount.integer' => 'Сумма указана в неверном формате.',
            'amount.min' => 'Сумма должна быть больше нуля.',
            'request_id' => 'Не удалось проверить запрос. Обновите страницу и попробуйте ещё раз.',
            'paid_until.date' => 'Указана неверная дата окончания подписки.',
            'activate_subscription.boolean' => 'Указано неверное значение для подключения подписки.',
        ];
    }
}
