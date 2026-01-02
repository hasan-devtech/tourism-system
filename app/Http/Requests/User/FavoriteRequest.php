<?php

namespace App\Http\Requests\User;

use App\Traits\ApiResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Http\FormRequest;


class FavoriteRequest extends FormRequest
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
            'favoritable_type' => 'required|string|in:flight,tour',
            'favoritable_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    if ($this->favoritable_type === 'flight' && !\App\Models\Flight::where('id', $value)->where('active', 1)->exists()) {
                        $fail('Something error.');
                    }
                    if ($this->favoritable_type === 'tour' && !\App\Models\Tour::where('id', $value)->exists()) {
                        $fail('The selected tour does not exist.');
                    }
                },
            ],
        ];
    }
}
