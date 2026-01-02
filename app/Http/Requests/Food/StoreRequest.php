<?php

namespace App\Http\Requests\Food;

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
        return [
            'foods' => 'required|array',
            'foods.*.name' => 'required|string|max:255|unique:foods,name',
            'foods.*.category' => 'required|in:Main Course,Snack,Dessert',
            'foods.*.type' => 'required|in:Vegetarian,Non-Vegetarian,Vegan',
        ];
    }
}
