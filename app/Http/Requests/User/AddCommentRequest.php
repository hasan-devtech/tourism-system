<?php

namespace App\Http\Requests\User;

use App\Traits\ApiResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Http\FormRequest;


class AddCommentRequest   extends FormRequest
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
            'commentable_id' => 'required|integer',
            'commentable_type' => 'required|string|in:tour,flight',
            'body' => 'required|string|max:255',
        ];
    }
}
