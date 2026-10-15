<?php

namespace App\Http\Requests\Auth;

use App\Models\SellerUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EditProfileRequest extends FormRequest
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
            'name' => ['sometimes', 'string'],
            'avatar' => ['sometimes','nullable','image','mimes:jpg,jpeg,png','max:5120'],
            'password'=>['sometimes','string'],
            'phone'=>['sometimes','string',Rule::unique(SellerUser::class,'phone')->ignore($this->user()->id)]

        ];
    }
}
