<?php

namespace App\Http\Requests\Servic;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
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
        $service_id = $this->route('service_id'); 
        return [
            "name"=>["required","string","max:255",Rule::unique("services","name")->ignore($service_id)],
            "description"=>["required_with:services","string","max:500",Rule::unique("services","description")->ignore($service_id)],
        ];
    }
}
