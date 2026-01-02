<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxSeatsPerBooking = config('app.max_seats_per_booking');
        return [
            'seat_class' => 'required_if:bookable_type,flight|string|in:economy,business,first_class',
            'seat_count' => 'required|integer|min:1|max:' . $maxSeatsPerBooking,
            'food_items' => [
                'array',
                function ($attribute, $value, $fail) {
                    if ($this->input('bookable_type') === 'tour' && !empty($value)) {
                        $fail('Food items are not applicable for tour bookings.');
                    }
                }
            ],
            'food_items.*' => 'integer|exists:flight_food,food_id',
            'services' => [
                'array',
                function ($attribute, $value, $fail) {
                    if ($this->input('bookable_type') === 'flight' && !empty($value)) {
                        $fail('Services are not applicable for flight bookings.');
                    }
                }
            ],
            'services.*' => 'integer|exists:service_tours,service_id',
        ];
    }
}
