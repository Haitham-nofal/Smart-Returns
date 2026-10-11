<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => [
                'required',
                'string',
                Rule::in([
                    'orders',
                    'returns',
                    'refunds',
                    'account',
                ]),
            ],

            'subject' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'return_id' => [
                'nullable',
                'integer',
                'exists:return_requests,id',
            ],
        ];
    }
}