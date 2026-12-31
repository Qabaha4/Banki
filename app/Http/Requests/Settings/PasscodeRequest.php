<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class PasscodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'passcode' => ['required', 'regex:/^(\d{4}|\d{6})$/D', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'passcode.regex' => 'The passcode must be 4 or 6 digits.',
            'passcode.confirmed' => 'The passcode confirmation does not match.',
        ];
    }
}
