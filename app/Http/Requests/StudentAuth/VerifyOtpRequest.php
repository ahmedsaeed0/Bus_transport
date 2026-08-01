<?php

namespace App\Http\Requests\StudentAuth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20'],
            'otp' => ['required', 'string', 'min:5', 'max:6'],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
