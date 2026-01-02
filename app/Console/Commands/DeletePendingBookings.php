<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\Seat;
use App\Models\Tour;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeletePendingBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */    protected $signature = 'bookings:cleanup-pending';

    protected $description = 'Delete all pending bookings within 3 days of departure and reset seat availability';

    public function handle()
    {
        DB::beginTransaction();

        try {
            $threeDaysFromNow = Carbon::now()->addDays(3);

            // Find all pending bookings within 3 days of departure
            $pendingBookings = Booking::where('status', 'pending')
                ->whereHas('bookable', function ($query) use ($threeDaysFromNow) {
                    $query->where('departure_time', '<', $threeDaysFromNow);
                })
                ->get();

            foreach ($pendingBookings as $booking) {
                // Handle seat reset based on bookable type
                $bookable = $this->getBookable($booking->bookable_type, $booking->bookable_id);
                if ($booking->bookable_type === Flight::class) {
                    $this->handleFlightSeatReset($bookable, $booking->seat_class, $booking->seats_booked);
                } elseif ($booking->bookable_type === Tour::class) {
                    $this->handleTourSeatReset($bookable, $booking->seats_booked);
                }

                // Delete the pending booking
                $booking->delete();
            }

            DB::commit();
            $this->info('Cleaned up pending bookings and reset seat availability within 3 days of departure');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Failed to clean up pending bookings: ' . $e->getMessage());
        }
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

    protected function handleFlightSeatReset($flight, $seatClass, $seatCount)
    {
        $seats = Seat::where('flight_id', $flight->id)
            ->where('class', $seatClass)
            ->where('is_booked', true)
            ->take($seatCount)
            ->get();

        foreach ($seats as $seat) {
            $seat->is_booked = false;
            $seat->save();
        }

        $flight->available_seats += $seatCount;
        $flight->save();
    }

    protected function handleTourSeatReset($tour, $seatCount)
    {
        $tour->available_seats += $seatCount;
        $tour->save();
    }

}
