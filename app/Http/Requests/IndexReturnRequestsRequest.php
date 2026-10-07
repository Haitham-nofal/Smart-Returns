<?php

namespace App\Http\Requests;

use App\Models\ReturnRequest;
use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexReturnRequestsRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return $this->user()?->seller?->status === 'active';
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            $this->errorResponse('Your seller account is not active.', statusCode: 403)
        );
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([
                ReturnRequest::STATUS_PENDING,
                ReturnRequest::STATUS_APPROVED,
                ReturnRequest::STATUS_IN_TRANSIT,
                ReturnRequest::STATUS_RECEIVED,
                ReturnRequest::STATUS_REFUNDED,
                ReturnRequest::STATUS_REJECTED,
                ReturnRequest::STATUS_CANCELLED,
            ])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            $this->errorResponse('Validation failed.', $validator->errors()->toArray(), 422)
        );
    }
}
