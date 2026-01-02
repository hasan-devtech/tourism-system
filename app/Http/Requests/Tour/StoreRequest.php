<?php

namespace App\Http\Requests\Tour;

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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'start_date' => 'required|date|after:now',
            'end_date' => 'required|date|after:start_date',
            'price' => 'required|numeric|min:0',
            'capacity' => 'required|integer|min:0',
            'cancellation_fee' => 'required|numeric|min:0',
            'contact_info' => 'required|array',
            'contact_info.email' => 'required|email',
            'contact_info.phone' => $user->role->name == 'Tours Admin' ? 'required|string|max:20' : 'nullable',
            'contact_info.company_name' => $user->role->name == 'Tours Admin' ? 'required|string|max:255' : 'nullable',
            'cities' => 'required|array|min:2',
            'cities.*.city_id' => 'required|integer|exists:cities,id',
            'cities.*.start_city' => 'required|boolean',
            'cities.*.end_city' => 'required|boolean',
            'cities.*.addresses' => 'nullable|array',
            'activities' => 'array',
            'activities.*.activity_id' => 'required|integer|exists:activities,id|distinct',
            'activities.*.description' => 'nullable|string',
            'services' => 'array',
            'services.*.service_id' => 'required|integer|exists:services,id|distinct',
            'services.*.included_in_base_price' => 'required|boolean',
            'services.*.additional_price' => 'nullable|numeric|min:0',
        ];

    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $cities = $this->input('cities', []);
            $startCities = array_filter($cities, fn($city) => $city['start_city']);
            $endCities = array_filter($cities, fn($city) => $city['end_city']);
            $cityIds = array_column($cities, 'id');
            $duplicateCityIds = array_unique(array_diff_assoc($cityIds, array_unique($cityIds)));

            if (count($startCities) != 1) {
                $validator->errors()->add('cities', 'There must be exactly one start city.');
            }

            if (count($endCities) != 1) {
                $validator->errors()->add('cities', 'There must be exactly one end city.');
            }

            if (!empty($duplicateCityIds)) {
                $validator->errors()->add('cities', 'Cities must be unique in the tour.');
            }

            foreach ($cities as $index => $city) {
                if ($city['start_city'] && $city['end_city']) {
                    $validator->errors()->add("cities.{$index}", 'A city cannot be both start and end city.');
                }
            }

            $services = $this->input('services', []);
            foreach ($services as $index => $service) {
                if ($service['included_in_base_price']) {
                    if ($service['additional_price'] !== 0.0) {
                        $validator->errors()->add("services.{$index}", 'If included_in_base_price is true, additional_price must be 0.');
                    }
                } else {
                    if ( $service['additional_price'] <= 0) {
                        $validator->errors()->add("services.{$index}", 'If included_in_base_price is false, additional_price must be a positive number.');
                    }
                }
            }
        });
    }
}
