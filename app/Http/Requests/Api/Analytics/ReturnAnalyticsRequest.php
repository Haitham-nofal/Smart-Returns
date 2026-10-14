<?php

namespace App\Http\Requests\Api\Analytics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReturnAnalyticsRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period'    => ['nullable', 'string', 'in:7d,30d,90d,1y,this_year,custom'],
            'from_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to_date'   => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'seller_id' => ['nullable', 'integer', 'exists:sellers,id'],
            'sort_by'   => ['nullable', 'string', 'in:count,return_rate,rate'],
            'limit'     => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * Custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_date.required_if' => 'The from_date field is required when period is custom.',
            'to_date.required_if'   => 'The to_date field is required when period is custom.',
            'from_date.date_format' => 'The from_date must match the date format YYYY-MM-DD.',
            'to_date.date_format'   => 'The to_date must match the date format YYYY-MM-DD.',
            'to_date.after_or_equal' => 'The to_date must be a date after or equal to from_date.',
        ];
    }
}
