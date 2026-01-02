<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Booking;

class AlertBookingConfirmationNotification extends Notification 
{
    use Queueable;

    protected $booking;

    /**
     * Create a new notification instance.
     *
     * @param Booking $booking
     */
    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }
    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
        ->subject('Reminder: Confirm Your Booking')
        ->greeting('Hello ' . $notifiable->name . ',')
        ->line('Please confirm your pending-booking before it is automatically deleted,Booking Details:')
        ->line('Special Code: ' . $this->getSpecialCodeOrNull())
        ->line('Booking Reference: ' . $this->booking->id)
        ->line('Seats Booked: ' . $this->booking->seats_booked)
        ->line('Booking Date: ' . $this->booking->created_at)
        ->line('Departure Date: ' . $this->booking->bookable->departure_time)
        ->line('Arrival Date:  ' . $this->booking->bookable->arrival_time)
        ->line('Thank you for using our service!');
}

/**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'booking_id' => $this->booking->id,
            'message' => 'Please confirm your booking before it is automatically deleted.',
            'bookable_type' => $this->booking->bookable_type,
            'special_code' => $this->getSpecialCodeOrNull(),
            'booking_date' => $this->booking->booking_date,
            'seats_booked' => $this->booking->seats_booked,
            'seat_class' => $this->booking->seat_class,
            'total_price' => $this->booking->total_price,
            'currency' => $this->booking->currency ?? 'USD',
            'departure_time' => $this->booking->bookable->departure_time->format('Y-m-d H:i:s'),
        ];
    }
    protected function getSpecialCodeOrNull()
    {
        return $this->booking->bookable->special_code ?? null;
    }
}

