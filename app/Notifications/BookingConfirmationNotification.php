<?php

namespace App\Notifications;

use App\Models\Food;
use App\Models\Service;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $booking;

    public function __construct($booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        // Retrieve food items and services associated with the booking
        $foodItems = $this->booking->items()->where('itemable_type', Food::class)->get();
        $services = $this->booking->items()->where('itemable_type', Service::class)->get();

        // Create the mail message
        $mailMessage = (new MailMessage)
            ->subject('Booking Confirmation')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Your booking has been confirmed.')
            ->line('Booking ID: ' . $this->booking->id)
            ->line('Total Price: ' . $this->booking->total_price)
            ->line('Seats Booked: ' . $this->booking->seats_booked)
            ->line('Thank you for using our application!');

        // Add food items if available
        if ($foodItems->isNotEmpty()) {
            $mailMessage->line('Food Items:');
            foreach ($foodItems as $foodItem) {
                $mailMessage->line('- ' . $foodItem->itemable->name . ' - ' . $foodItem->itemable->price);
            }
        }

        // Add services if available
        if ($services->isNotEmpty()) {
            $mailMessage->line('Services:');
            foreach ($services as $service) {
                $mailMessage->line('- ' . $service->itemable->name . ' - ' . $service->itemable->additional_price);
            }
        }

        return $mailMessage;
    }

    public function toArray($notifiable)
    {
        // Convert the notification data to an array if needed
        return [
            'booking_id' => $this->booking->id,
            'total_price' => $this->booking->total_price,
            'food_items' => $this->booking->items()->where('itemable_type', Food::class)->get()->map(function ($item) {
                return $item->itemable->name;
            })->toArray(),
            'services' => $this->booking->items()->where('itemable_type', Service::class)->get()->map(function ($item) {
                return $item->itemable->name;
            })->toArray(),
        ];
    }
}
