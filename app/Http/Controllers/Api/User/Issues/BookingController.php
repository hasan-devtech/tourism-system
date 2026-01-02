<?php
namespace App\Http\Controllers\Api\User\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\ConfirmBookingRequest;
use App\Http\Requests\Booking\CreateBookingRequest;
use App\Http\Resources\Booking\BookingResource;
use App\Http\Resources\Booking\SummaryBookingResource;
use App\Models\BookingAttempt;
use App\Models\BookingItem;
use App\Notifications\BookingConfirmationNotification;
use App\Services\StripeService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use App\Services\ExchangeRateService;
use Stripe\PaymentIntent;
use Illuminate\Support\Facades\Auth;
use App\Models\{Admin, Booking, Company, Seat, FlightFood, ServicesTour, Tour, Flight, Food, Service, ServiceTour, User};
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    private $bookingAttemptLimit = 3; // Max booking attempts allowed
    private $timeFrame = 3; // Time frame in minutes


    public function createBooking(CreateBookingRequest $request)
    {
        DB::beginTransaction();

        try {
            $user = $request->user();

            if ($this->hasExceededBookingAttempts($user->id)) {
                return ApiResponse::sendResponse(429,"Too many booking attempts. Please try again later",[]);
            }
            $this->trackBookingAttempt($user->id);
            $bookableType = $request->input('bookable_type');
            $bookableId = $request->input('bookable_id');
            $seatClass = $request->input('seat_class');
            $seatCount = $request->input('seat_count');
            $foodItems = $request->input('food_items', []);
            $services = $request->input('services', []);

            $bookableClass = $this->getModelClass($bookableType);
            if (!$bookableClass) {
                DB::rollBack();
                return ApiResponse::sendResponse(400,"Invalid bookable type",[]);
            }

            $bookable = $bookableClass::find($bookableId);
            if (!$bookable || !$bookable->active == 1) {
                DB::rollBack();
                return ApiResponse::sendResponse(404,"Not found or inactive",[]);
            }
            if (!$bookable->isAvailable()) {
                return ApiResponse::sendResponse(400,"is not available.",[]);
            }
            $totalPrice = 0;
            if ($bookableType == 'flight') {
                $totalPrice = $this->handleFlightBooking($bookable, $seatClass, $seatCount, $foodItems);
            } elseif ($bookableType == 'tour') {
                $totalPrice = $this->handleTourBooking($bookable,$seatCount, $services);
            }

            if ($totalPrice instanceof \Illuminate\Http\JsonResponse) {
                DB::rollBack();
                return $totalPrice; // Return error response if any
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'bookable_id' => $bookableId,
                'bookable_type' => $bookableClass,
                'seats_booked' => $seatCount,
                'total_price' => $totalPrice,
                'seat_class' => $seatClass ?? null,
                'status' => "pending",
            ]);

            // Attach food items to the booking, if any
        if (!empty($foodItems)) {
            foreach ($foodItems as $foodId) {
                BookingItem::create([
                    'booking_id' => $booking->id,
                    'itemable_id' => $foodId,
                    'itemable_type' => Food::class
                ]);
            }
        }

        // Attach services to the booking, if any
        if (!empty($services)) {
            foreach ($services as $serviceId) {
                BookingItem::create([
                    'booking_id' => $booking->id,
                    'itemable_id' => $serviceId,
                    'itemable_type' => Service::class
                ]);
            }    
        }
        $departureTime = Carbon::parse($bookable->departure_time);
        $currentTime = Carbon::now();
        $daysUntilDeparture = $currentTime->diffInDays($departureTime);

        Log::info('Departure Time: ' . $departureTime);
        Log::info('Current Time: ' . $currentTime);
        Log::info('Days Until Departure: ' . $daysUntilDeparture);

        if ($daysUntilDeparture <= 3) {
            $this->confirmBookingWithFundsCheck($booking, $totalPrice);

        }
        // Check if the booking status was changed to "confirmed"
        if ($booking->status === 'confirmed') {
            // Send booking confirmation email
            $user->notify(new BookingConfirmationNotification($booking));
        }
            DB::commit();
            return ApiResponse::sendResponse(201,"Booking Created Successfully:",new BookingResource($booking)); 
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500,"Booking failed:". $e->getMessage(),[]);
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
            $flight->available_seats -= $seats->count();
            $flight->save(); // Save the updated flight object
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

    protected function getModelClass($type)
    {
        $models = [
            'flight' => Flight::class,
            'tour' => Tour::class,
        ];

        return $models[$type] ?? null;
    }

    private function hasExceededBookingAttempts($userId)
    {
        $timeFrame = Carbon::now()->subMinutes($this->timeFrame);
        $attemptCount = BookingAttempt::where('user_id', $userId)
            ->where('attempted_at', '>=', $timeFrame)
            ->count();

        return $attemptCount >= $this->bookingAttemptLimit;
    }

    private function trackBookingAttempt($userId)
    {
        BookingAttempt::create([
            'user_id' => $userId,
            'attempted_at' => Carbon::now(),
        ]);
    }

    public function confirmBooking(ConfirmBookingRequest $request)
    {
        $user = $request->user();
        try {
            // Extract data from request
            $bookingId = $request->input('booking_id');


            // Fetch booking details
            $booking = Booking::where('id', $bookingId)
                ->where('user_id', $user->id)
                ->first();

            if (!$booking) {
                return ApiResponse::sendResponse(404, "Booking not found", []);
            }

            // Check if the booking is already confirmed
            if ($booking->status === 'confirmed' ) {
                return ApiResponse::sendResponse(400, "Booking has already been confirmed", []);
            }
            // Check if the booking is already confirmed
            if ($booking->status === 'cancelled') {
                return ApiResponse::sendResponse(400, "Booking has been cancelled and cannot be confirmed", []);
            }

            // Confirm booking and handle wallet transactions
            $this->confirmBookingWithFundsCheck($booking, $booking->total_price);
                    // Check if the booking status was changed to "confirmed"
            if ($booking->status === 'confirmed') {
                // Send booking confirmation email
                $user->notify(new BookingConfirmationNotification($booking));
            }

            // Return success response
            return ApiResponse::sendResponse(200, "Booking confirmed successfully", new BookingResource($booking));
        } catch (\Exception $e) {
            return ApiResponse::sendResponse(400, "Failed to confirm booking: " . $e->getMessage(), []);
        }
    }

    protected function confirmBookingWithFundsCheck($booking, $totalPrice)
    {
        DB::beginTransaction();
    
        try {
            // Retrieve the user who made the booking
            $user = User::find($booking->user_id);
    
            // Check if the user has enough funds
            if ($user->wallet < $totalPrice) {
                DB::rollBack();
                throw new \Exception("Insufficient funds in user wallet.");
            }
    
            // Deduct the price from the user's wallet
            $user->wallet -= $totalPrice;
            $user->save();
    
            // Retrieve bookable creator details
            $bookableType = $booking->bookable_type;
            $bookableId = $booking->bookable_id;
    
            $details = $this->getBookableCreatorDetails($bookableType, $bookableId);
            if ($details === null) {
                DB::rollBack();
                return ApiResponse::sendResponse(400, "Invalid bookable details", []);
            }
            // Handle funds transfer based on creator type
            $this->transferFunds($details, $totalPrice);
    
            // Mark the booking as confirmed
            $booking->status = 'confirmed';
            $booking->save();
    
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e; // Re-throw the exception to handle it in the calling method
        }
    }
/**
 * Get the bookable creator details
 */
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

/**
 * Transfer funds based on creator type
 */
protected function transferFunds($details, $totalPrice)
{
    if ($details['creator_type'] === Company::class) {
        $company = Company::find($details['creator_id']);
        if (!$company) {
            throw new \Exception("Company not found");
        }
        $company->wallet += $totalPrice;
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
        $admin->wallet += $totalPrice;
        $admin->save();
    } else {
        throw new \Exception("Invalid creator type");
    }
}
    




    
    public function getUserBookings(Request $request)
    {
        $user = $request->user();
        $bookings = Booking::where('user_id', $user->id)->get();
        return ApiResponse::sendResponse(200, "All Bookings Here", SummaryBookingResource::collection($bookings));
    }


    
    public function showBooking(Request $request)
    {
        $user = $request->user();
        $bookingId = $request->input('booking_id');
        $booking = Booking::where('id', $bookingId)
        ->where('user_id', $user->id)
        ->first();
        if (!$booking) {
            return ApiResponse::sendResponse(404,"Booking not found",[]);
        }
        return ApiResponse::sendResponse(200, "Bookings Details",new BookingResource($booking));
    }

}
