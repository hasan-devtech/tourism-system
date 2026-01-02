<?php

namespace App\Http\Requests\Company;

use App\Rules\ValidCompanyRole;
use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class FilterCompanyRequest extends FormRequest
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
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'active' => 'sometimes|in:0,1',
            'role_id' => ["sometimes","string","exists:roles,id", new ValidCompanyRole],
            'order_by' => 'sometimes|string|in:name,created_at',
        ];
    }
}
