<?php

namespace App\Http\Requests\SuperAdmin;

use App\Rules\ValidAdminRole;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules; 
class UpdateAdminRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator){
        $response=ApiResponse::sendResponse(422,"Validation Errors",$validator->errors());
        throw new ValidationException($validator,$response);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $admin_id = $this->route('admin_id'); 
        return [
            "name"=>["required","string","max:255",Rule::unique("admins","name")->ignore($admin_id)],
            "email"=>["required","email",Rule::unique("admins","email")->ignore($admin_id)],
            "password"=>["required",Rules\Password::defaults()],
            "role_id"=>["required","numeric","exists:roles,id",new ValidAdminRole]
        ];
    }
}
