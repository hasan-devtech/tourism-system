<?php

namespace App\Http\Requests\Places;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class UpdateCityRequest extends FormRequest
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
        $city_id =$this->route("city_id");
        return [
            "name"=>["required","string","max:255",Rule::unique("cities","name")->ignore($city_id)],
        ];
    }
}
