<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => [
                'nullable',
                'string',
                'max:5000',
                'required_without:attachments',
            ],

            'attachments' => [
                'nullable',
                'array',
                'min:1',
                'max:5',
                'required_without:body',
            ],

            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,mp4,mov,mp3,wav,pdf,doc,docx,xls,xlsx,txt',
            ],
        ];
    }
}