<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token'       => ['required', 'string', 'max:500'],
            'device_type' => ['nullable', 'string', 'in:web,android,ios'],
        ];
    }
}
