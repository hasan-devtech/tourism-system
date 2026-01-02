<?php

namespace App\Http\Requests\Flight;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class FilterFlightsRequest extends FormRequest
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
            'departure_city_id' => 'sometimes|integer|exists:cities,id',
            'arrival_city_id' => 'sometimes|integer|exists:cities,id',
            'departure_date' => 'sometimes|date|after_or_equal:today',
            'food_id' => 'sometimes|array',
            'food_id.*' => 'integer|exists:foods,id',
            'budget' => 'sometimes|numeric|min:0',
            'is_available' => 'sometimes|in:0,1',
        ];
    }
}
