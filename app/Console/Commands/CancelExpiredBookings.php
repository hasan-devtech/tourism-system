<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

class CancelExpiredBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'delete all bookings that has status pending and the depature-time of bookable-type <= 3 days';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = now();
        $expiredBookings = Booking::where('status', 'pending')
            ->where('expires_at', '<', $now)
            ->get();

        foreach ($expiredBookings as $booking) {
            // Optionally, revert seat reservations or other clean-up
            $booking->status = 'canceled'; // Update status to canceled
            $booking->save();
        }

        $this->info('Expired bookings have been canceled.');
    }
}
