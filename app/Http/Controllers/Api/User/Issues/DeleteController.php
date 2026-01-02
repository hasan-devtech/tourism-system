<?php

namespace App\Http\Controllers\Api\User\Issues;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\ArchivedUsersResource;
use App\Models\Admin;
use App\Models\ArchivedUser;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Flight;
use App\Models\Seat;
use App\Models\Tour;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeleteController extends Controller
{
    public function deleteAccount(Request $request)
    {
        DB::beginTransaction();
    
        try {
            $user = $request->user();
            $currentDate = Carbon::now();
    
            // Fetch confirmed bookings that are still eligible for a refund
            $bookings = Booking::where('user_id', $user->id)
                ->where('status', 'confirmed')
                ->whereHas('bookable', function ($query) use ($currentDate) {
                    $query->where('departure_time', '>=', (clone $currentDate)->addDays(3));
                })
                ->get();
            $bookingsWithoutRefunds = Booking::where('user_id', $user->id)
                ->where('status', 'confirmed')
                ->whereHas('bookable', function ($query) use ($currentDate) {
                    $query->where('departure_time', '<', (clone $currentDate)->addDays(3));
                })
                ->get();
            $pendingBookings = Booking::where('user_id', $user->id)
            ->where('status', 'pending')
            ->get();
            if (!$pendingBookings->isEmpty()){
                foreach ($pendingBookings as $booking) {
                    // Reset the seats (no refund or funds deduction needed)
                    $this->resetSeats($booking);
        
                    // Delete the booking
                    $booking->delete();
                }
            }
            if (!$bookingsWithoutRefunds->isEmpty()){
                foreach ($bookingsWithoutRefunds as $booking) {
                    $this->resetSeats($booking);
                    $booking->delete();
                }
            }
            $totalRefundAmount = 0;
            if (!$bookings->isEmpty()) {
                foreach ($bookings as $booking) {
                    // Reset the seats
                    $this->resetSeats($booking);
    
                    $refundAmount = $booking->total_price - $booking->bookable->cancellation_fee;
    
                    // Deduct refund amount from the creator's wallet
                    $details = $this->getBookableCreatorDetails($booking->bookable_type, $booking->bookable_id);
                    $this->deductFunds($details, $refundAmount);
                    $totalRefundAmount += $refundAmount;
    
                    // Refund the user
                    $user->wallet += $refundAmount;
    
                    // Delete the booking
                    $booking->delete();
                }
    
                $user->save();
            }
            // Modify the email to ensure uniqueness in the archived_users table
        $archivedEmail = $user->email . '_archived_' . time();
    
            // Archive the user
            ArchivedUser::create([
                'original_user_id' => $user->id,
                'name' => $user->name,
                'email' =>  $archivedEmail,
                'total_money' => $user->wallet ?? 0,  // Ensure total_money is not null
                'total_refunded_amount' => $totalRefundAmount,
                'deleted_at' => Carbon::now(),
            ]);
    
            // Delete the user
            $user->delete();
    
            DB::commit();
    
            return ApiResponse::sendResponse(200, "Account deleted, bookings refunded", []);
        } catch (\Exception $e) {
            Log::error('Account deletion failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'stack' => $e->getTraceAsString()
            ]);
            DB::rollBack();
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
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
    if (!$tour) {
        throw new \Exception("Tour not found");
    }
    $tour->available_seats += $seatCount;
    $tour->save();
}

public function getArchivedUsers()
{
    $archivedUsers = ArchivedUser::all();
    return ApiResponse::sendResponse(200, "archived users", ArchivedUsersResource::collection($archivedUsers));
}
}
