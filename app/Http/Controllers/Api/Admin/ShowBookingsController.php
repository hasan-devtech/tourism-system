<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\GetBookingsToAdminRequest;
use App\Http\Requests\Booking\GetBookingsToAdminResource;
use App\Http\Resources\Booking\BookingsWithUsersResource;
use App\Models\Booking;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;


class ShowBookingsController extends Controller
{
    public function getBookings(GetBookingsToAdminRequest $request)
{
    $bookableType = $request->input('bookable_type');
    $bookableId = $request->input('bookable_id');
    $bookings = Booking::where('bookable_type', $this->mapBookableType($bookableType))
                    ->where('bookable_id', $bookableId)
                    ->with('user') // Eager load the user relationship
                    ->get();
    return ApiResponse::sendResponse(200,"All Bookings",BookingsWithUsersResource::collection($bookings));
}

private function mapBookableType($type)
{
    $types = [
        'flight' => \App\Models\Flight::class,
        'tour' => \App\Models\Tour::class,
    ];
    return $types[$type] ?? null;
}
}
