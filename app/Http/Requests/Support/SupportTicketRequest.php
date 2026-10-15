<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class SupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        $requiredOrSometimes = $creating
            ? 'required'
            : 'sometimes';

        $rules = [
            'category' => [
                $requiredOrSometimes,
                'string',
                'in:orders,returns,refunds,account',
            ],

            'subject' => [
                $requiredOrSometimes,
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:10000',
            ],

            'return_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:return_requests,id',
            ],
        ];

        if ($creating) {
            $rules['attachments'] = [
                'sometimes',
                'array',
                'max:5',
            ];

            $rules['attachments.*'] = [
                'bail',
                'file',
                'mimes:jpg,jpeg,png,webp,mp4,mov,mp3,wav,pdf,doc,docx,xls,xlsx,txt',
                'max:10240',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'attachments.array' => 'Attachments must be an array of files.',
            'attachments.max' => 'You can upload a maximum of 5 files.',
            'attachments.*.file' => 'Each attachment must be a valid file.',
            'attachments.*.mimes' => 'One or more attachments have an unsupported file type.',
            'attachments.*.max' => 'Each attachment must not exceed 10 MB.',
        ];
    }
}