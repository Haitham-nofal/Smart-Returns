<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupportTicketIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    'open',
                    'in_progress',
                    'awaiting_seller',
                    'resolved',
                    'closed',
                ]),
            ],

            'category' => [
                'nullable',
                'string',
                Rule::in([
                    'orders',
                    'returns',
                    'refunds',
                    'account',
                ]),
            ],

            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}