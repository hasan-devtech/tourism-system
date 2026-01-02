<?php

namespace App\Http\Requests\Food;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        $food_id =$this->route("food_id");
        return [
            'name' => ['required','string','max:255',Rule::unique("foods","name")->ignore($food_id)],
            'category' => 'required|in:Main Course,Snack,Dessert',
            'type' => 'required|in:Vegetarian,Non-Vegetarian,Vegan',
        ];
    }
}
