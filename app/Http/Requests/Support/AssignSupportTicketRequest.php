<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'assigned_agent_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('support_agents', 'id')
                    ->where('status', 'active'),
            ],
        ];
    }
}