<?php

namespace App\Http\Requests\Auth\Company;

use App\Rules\ValidCompanyRole;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules; 

class RegisterRequest extends FormRequest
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
            "name"=>["required","string","max:255","unique:companies"],
            "email"=>["required","email","unique:companies"],
            "phone_number"=>["required","numeric","digits_between:10,20","unique:companies,phone_number"],
            "password"=>["required","confirmed",Rules\Password::defaults()],
            "role_id"=>["required","numeric","exists:roles,id",new ValidCompanyRole],
            'commercial_register_file' => 'required|file|mimes:pdf|max:2048',
        ];
    }
}
