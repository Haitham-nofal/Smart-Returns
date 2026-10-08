<?php

namespace App\Http\Requests;

use App\Models\Refund;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexRefundRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status'   => [
                'nullable',
                'string',
                Rule::in([
                    'all',
                    'rejected',
                    Refund::STATUS_PENDING,
                    Refund::STATUS_COMPLETED,
                    Refund::STATUS_FAILED,
                    Refund::STATUS_ESCALATED,
                ]),
            ],
            'reason'    => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date'],
            'method'    => [
                'nullable',
                'string',
                Rule::in([
                    Refund::METHOD_CARD,
                    Refund::METHOD_WALLET,
                    Refund::METHOD_BANK_TRANSFER,
                    Refund::METHOD_STORE_CREDIT,
                ]),
            ],
            'search'    => ['nullable', 'string', 'max:100'],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'      => ['nullable', 'integer', 'min:1'],
        ];
    }
}
