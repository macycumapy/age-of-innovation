<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PasswordUpdateRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Введите текущий пароль.',
            'current_password.string' => 'Неверный текущий пароль.',
            'current_password.current_password' => 'Неверный текущий пароль.',
            'password.required' => 'Введите новый пароль.',
            'password.string' => 'Пароль должен быть строкой.',
            'password.min' => 'Новый пароль должен содержать не менее :min символов.',
            'password.confirmed' => 'Новый пароль и его подтверждение не совпадают.',
        ];
    }
}
