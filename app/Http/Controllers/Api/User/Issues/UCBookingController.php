<?php

namespace App\Http\Controllers\Api\User\issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CancelBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Http\Resources\Booking\BookingResource;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Company;
use App\Models\Flight;
use App\Models\FlightFood;
use App\Models\Food;
use App\Models\Seat;
use App\Models\Service;
use App\Models\ServiceTour;
use App\Models\Tour;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UCBookingController extends Controller
{
    public function updateBooking(UpdateBookingRequest $request, $bookingId)
    {
        DB::beginTransaction();

        try {
            $user = $request->user();
            $booking = Booking::where('id', $bookingId)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->first();

            if (!$booking) {
                DB::rollBack();
                return ApiResponse::sendResponse(404, "Booking not found or already confirmed/canceled", []);
            }

            $bookableType = $booking->bookable_type;
            $bookableId = $booking->bookable_id;
            $seatClass = $request->input('seat_class');
            $seatCount = $request->input('seat_count');
            $foodItems = $request->input('food_items', []);
            $services = $request->input('services', []);

            $bookable = $this->getModelClass($bookableType)::find($bookableId);
            if (!$bookable || $bookable->active != 1) {
                DB::rollBack();
                return ApiResponse::sendResponse(404, "Not found or inactive", []);
            }
            if (!$bookable->isAvailable()) {
                return ApiResponse::sendResponse(400, "is not available.", []);
            }

            $totalPrice = 0;
            if ($bookableType == Flight::class) {
                $totalPrice = $this->handleFlightBooking($bookable, $seatClass, $seatCount, $foodItems);
            } elseif ($bookableType == Tour::class) {
                $totalPrice = $this->handleTourBooking($bookable, $seatCount, $services);
            }

            if ($totalPrice instanceof \Illuminate\Http\JsonResponse) {
                DB::rollBack();
                return $totalPrice; // Return error response if any
            }

            $booking->update([
                'seats_booked' => $seatCount,
                'total_price' => $totalPrice,
            ]);

            $booking->items()->delete();
            if (!empty($foodItems)) {
                foreach ($foodItems as $foodId) {
                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'itemable_id' => $foodId,
                        'itemable_type' => Food::class
                    ]);
                }
            }

            if (!empty($services)) {
                foreach ($services as $serviceId) {
                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'itemable_id' => $serviceId,
                        'itemable_type' => Service::class
                    ]);
                }
            }

            DB::commit();
            return ApiResponse::sendResponse(200, "Booking Updated Successfully:", new BookingResource($booking));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update booking failed', ['error' => $e->getMessage()]);
            return ApiResponse::sendResponse(500, "Update booking failed: " . $e->getMessage(), []);
        }
    }

    protected function handleTourBooking($tour, $seatCount, $services)
    {
        DB::beginTransaction();
        try {
            // Check if there are enough available seats
            if ($tour->available_seats < $seatCount) {
                DB::rollBack();
                return ApiResponse::sendResponse(400,"Not enough seats available",[]);
            }
            // Decrement available seats
            $tour->available_seats -= $seatCount;
            $tour->save();
    
            // Calculate the base price for the seats
            $totalPrice = $tour->price * $seatCount;
            foreach ($services as $serviceId) {
                $service = ServiceTour::where('tour_id', $tour->id)
                    ->where('id', $serviceId)
                    ->where("included_in_base_price", false)
                    ->first();
                if ($service) {
                    $totalPrice += $service->additional_price;
                } else {
                    DB::rollBack();
                    return ApiResponse::sendResponse(400,"Invalid service selection, Maybe the service is included in base price",[]);
                }
            }
            DB::commit();
            return $totalPrice;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    public function handleFlightBooking($flight, $seatClass, $seatCount, $foodItems)
    {
        DB::beginTransaction();
        try {
            $totalPrice = 0;
            $seats = Seat::where('flight_id', $flight->id)
                ->where('class', $seatClass)
                ->where('is_booked', false)
                ->take($seatCount)
                ->get();
            if ($seats->count() < $seatCount) {
                DB::rollBack();
                return ApiResponse::sendResponse(400,"Not enough seats available in the selected class",[]);
            }
            foreach ($seats as $seat) {
                $totalPrice += $seat->price;
                $seat->is_booked = true;
                $seat->save();
            }
            foreach ($foodItems as $foodId) {
                $flightFood = FlightFood::where('flight_id', $flight->id)->where('food_id', $foodId)->first();
                if ($flightFood) {
                    $totalPrice += $flightFood->price;
                } else {
                    DB::rollBack();
                    return ApiResponse::sendResponse(400,"Invalid food item selection",[]);
                }
            }
            DB::commit();
            return $totalPrice;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    protected function getModelClass($type)
    {
        $models = [
            'flight' => Flight::class,
            'tour' => Tour::class,
        ];

        return $models[$type] ?? null;
    }












    public function deleteBooking(Request $request)
    {
        DB::beginTransaction();

        try {
            $user = $request->user();
            $bookingId = $request->input('booking_id');
            // Fetch the booking
            $booking = Booking::where('id', $bookingId)
                ->where('user_id', $user->id)
                ->first();

            if (!$booking) {
                return ApiResponse::sendResponse(404, "Booking not found", []);
            }

            // Ensure the booking is not past the departure time
            $bookable = $this->getBookable($booking->bookable_type, $booking->bookable_id);
            if ($booking->status === 'pending') {
                $this->resetSeats($booking);
                $booking->delete();
                DB::commit();
                return ApiResponse::sendResponse(200, "Pending booking deleted successfully", []);
            }

            if ($booking->status === 'cancelled') {
                return ApiResponse::sendResponse(400, "Booking is already cancelled", []);
            }
            $departureTime = Carbon::parse($bookable->departure_time);
            $currentTime = Carbon::now();
            $daysUntilDeparture = $currentTime->diffInDays($departureTime);
    

            // If the booking is confirmed, handle funds
            if ($booking->status === 'confirmed') {
                // Ensure the booking is not past the departure time
                if ($daysUntilDeparture <= 3) {
                    return ApiResponse::sendResponse(400, "Cannot cancel booking  within last 3 days to depature", []);
                }
                // Calculate the refund amount
                $refundAmount = $booking->total_price - $bookable->cancellation_fee;
                $details = $this->getBookableCreatorDetails($booking->bookable_type, $booking->bookable_id);
                // Deduct the cancellation fee from the user's wallet
                if (!$this->checkWalletBalance($details, $refundAmount)) {
                    return ApiResponse::sendResponse(400, "Insufficient funds for refund", []);
                }
                $user->wallet += $refundAmount;
                $user->save();
                $this->deductFunds($details, $refundAmount);
                // Deduct from the creator's wallet
            }
            // Reset seats and availability
            $this->resetSeats($booking);
            // Mark the booking as cancelled
            $booking->status = 'cancelled';
            $booking->save();
            DB::commit();
            return ApiResponse::sendResponse(200, "Booking cancelled successfully", new BookingResource($booking));
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500, "Failed to cancel booking: " . $e->getMessage(), []);
        }
    }
    protected function checkWalletBalance($details, $amount)
{
    if ($details['creator_type'] === Company::class) {
        $company = Company::find($details['creator_id']);
        return $company && $company->wallet >= $amount;
    } elseif ($details['creator_type'] === Admin::class) {
        $admin = Admin::whereHas('role', function ($query) {
            $query->where('name', 'Super Admin');
        })->first();
        return $admin && $admin->wallet >= $amount;
    }
    throw new \Exception("Invalid creator type");
}

    protected function resetSeats($booking)
    {
        if ($booking->bookable_type === Flight::class) {
            $this->handleFlightSeatReset($booking->bookable_id, $booking->seat_class, $booking->seats_booked);
        } elseif ($booking->bookable_type === Tour::class) {
            $this->handleTourSeatReset($booking->bookable_id, $booking->seats_booked);
        }
    }

    protected function handleFlightSeatReset($flightId, $seatClass, $seatCount)
    {
        $seats = Seat::where('flight_id', $flightId)
            ->where('class', $seatClass)
            ->where('is_booked', true)
            ->take($seatCount)
            ->get();

        foreach ($seats as $seat) {
            $seat->is_booked = false;
            $seat->save();
        }

        $flight = Flight::find($flightId);
        $flight->available_seats += $seatCount;
        $flight->save();
    }

    protected function handleTourSeatReset($tourId, $seatCount)
    {
        $tour = Tour::find($tourId);
        $tour->available_seats += $seatCount;
        $tour->save();
    }

    protected function deductFunds($details, $amount)
    {
        if ($details['creator_type'] === Company::class) {
            $company = Company::find($details['creator_id']);
            if (!$company) {
                throw new \Exception("Company not found");
            }
            $company->wallet -= $amount;
            $company->save();
        } elseif ($details['creator_type'] === Admin::class) {
            $admin = Admin::find($details['creator_id']);
            if (!$admin) {
                throw new \Exception("Admin not found");
            }
            $admin = Admin::whereHas('role', function ($query) {
                $query->where('name', 'Super Admin');
            })->first();
            if (!$admin) {
                throw new \Exception("Super Admin not found");
            }
            $admin->wallet -= $amount;
            $admin->save();
        } else {
            throw new \Exception("Invalid creator type");
        }
    }

    protected function getBookableCreatorDetails($bookableType, $bookableId)
    {
        if ($bookableType === Flight::class) {
            $flight = Flight::find($bookableId);
            return [
                'creator_type' => $flight->flightable_type,
                'creator_id' => $flight->flightable_id
            ];
        } elseif ($bookableType === Tour::class) {
            $tour = Tour::find($bookableId);
            return [
                'creator_type' => $tour->tourable_type,
                'creator_id' => $tour->tourable_id
            ];
        }
        throw new \Exception("Invalid bookable type");
    }

    protected function getBookable($bookableType, $bookableId)
    {
        if ($bookableType === Flight::class) {
            return Flight::find($bookableId);
        } elseif ($bookableType === Tour::class) {
            return Tour::find($bookableId);
        }
        throw new \Exception("Invalid bookable type");
    }



}
