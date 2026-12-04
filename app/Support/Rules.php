<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** Shared validation rules (the HTML forms use the same limits: see partials/password-input and data-digits). */
class Rules
{
    /** Phone: digits only, 9–11 digits (Myanmar mobile 09xxxxxxxxx is 11). */
    const PHONE_PATTERN = '/^[0-9]{9,11}$/';

    public static function phone(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:11', 'regex:'.self::PHONE_PATTERN];
    }

    /** Strong password: 8–72 chars with upper & lower case letters, a number and a symbol. */
    public static function password(): array
    {
        return ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()];
    }

    public static function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number of 9 to 11 digits, numbers only (e.g. 09123456789).',
            'phone.max' => 'The phone number may have at most 11 digits.',
            'password.max' => 'The password may have at most 72 characters.',
        ];
    }

    /** Remove spaces, dashes and brackets a user may type in a phone number. */
    public static function cleanPhone(?string $phone): ?string
    {
        return $phone === null ? null : preg_replace('/[\s\-()+.]/', '', $phone);
    }
}
