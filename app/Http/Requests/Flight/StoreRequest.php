<?php

namespace App\Http\Requests\Flight;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreRequest extends FormRequest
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
        $user = $this->user();
        return [
            "title" => "required|string|max:255",
            'departure_city_id' => 'required|exists:cities,id',
            'arrival_city_id' => 'required|exists:cities,id|different:departure_city_id',
            'departure_time' => 'required|date|after:now',
            'arrival_time' => 'required|date|after:departure_time',
            'cancellation_fee' => 'required|numeric|min:0|max:100',
            'contact_info' => 'required|array',
            'contact_info.email' => 'required|email',
            'contact_info.phone' => $user->role->name == 'Airlines Admin' ? 'required|string|max:20' : 'nullable',
            'contact_info.company_name' => $user->role->name == 'Airlines Admin' ? 'required|string|max:255' : 'nullable',
            'seats' => 'required|array',
            'seats.*.class' => 'required|in:economy,business,first_class',
            'seats.*.number_of_seats' => 'required|integer|min:1',
            'seats.*.price' => 'required|numeric|min:0',
            'foods' => 'required|array',
            'foods.*.food_id' => 'required|exists:foods,id|distinct',
            'foods.*.description' => 'nullable|string',
            'foods.*.price' => 'required|numeric|min:0',
            "food_images" => "sometimes|array|max:5",
            "food_images.*" => "required_with:food_images", 
            "flight_images" => "sometimes|array|max:5",
            "flight_images.*" => "required_with:flight_images",
        ];
    }
}
