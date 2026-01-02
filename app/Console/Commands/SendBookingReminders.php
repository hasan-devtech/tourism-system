<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\AlertBookingConfirmationNotification;

use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-booking-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders to users about their pending bookings';
    public function handle()
    {
        $now = Carbon::now();
        $fourDaysFromNow = $now->addDays(4);
        // Find all pending bookings where the bookable departure time is more than 4 days away
        $pendingBookings = Booking::where('status', 'pending')
            ->whereHas('bookable', function ($query) use ($fourDaysFromNow) {
                $query->where('departure_time', '>', $fourDaysFromNow);
            })
            ->get();
        foreach ($pendingBookings as $booking) {
            // Send a notification to the user
            $booking->user->notify(new AlertBookingConfirmationNotification($booking));
            // Set a flag or note about the notification, or log it
            $this->info("Reminder sent to user ID {$booking->user_id} for booking ID {$booking->id}.");
            // Optionally, you could mark the booking as notified if needed for future reference.
        }
        $this->info('Reminders have been sent.');
    }
}

