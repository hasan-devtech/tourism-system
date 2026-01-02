<?php

namespace App\Http\Requests\Booking;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class GetBookingsToAdminRequest extends FormRequest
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
        // Dynamically create the validation rules
        $bookableType = $this->input('bookable_type');
        $tableName = $bookableType === 'flight' ? 'flights' : 'tours';
        return [
            'bookable_type' => 'required|string|in:flight,tour',
            'bookable_id' => 'required|integer|exists:' . $tableName . ',id',
        ];
    }
}
