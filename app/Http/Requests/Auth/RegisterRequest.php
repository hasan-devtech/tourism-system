<?php

namespace App\Http\Requests\Auth;

use App\Traits\ApiResponse;
use Carbon\Carbon;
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
        return [
            "name"=>["required","string","max:255"],
            "email"=>["required","email","unique:users,email"],
            "password"=>["required","confirmed",Rules\Password::defaults()],
            "gender"=>["required","in:male,female"],
            "birth_date"=>["required","date_format:Y-m-d","before_or_equal:". Carbon::now()->subYears(13)->format('Y-m-d')],
        ];
    }
}
