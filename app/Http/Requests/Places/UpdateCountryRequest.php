<?php

namespace App\Http\Requests\Places;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class UpdateCountryRequest extends FormRequest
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
        $country_id =$this->route("country_id");
        return [
            "name"=>["required","string","max:255",Rule::unique("countries","name")->ignore($country_id)],
        ];
    }
}
