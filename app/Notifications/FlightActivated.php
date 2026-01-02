<?php

namespace App\Notifications;

use App\Models\Flight;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FlightActivated extends Notification implements ShouldQueue
{
    use Queueable;

    protected $flight;

    public function __construct(Flight $flight)
    {
        $this->flight = $flight;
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
                    ->line('Your flight has been activated.')
                    ->line('Flight Details:')
                    ->line('Special Code: ' . $this->flight->special_code)
                    ->line('Departure City: ' . $this->flight->departureCity->name)
                    ->line('Arrival City: ' . $this->flight->arrivalCity->name)
                    ->line('Departure Time: ' . $this->flight->departure_time)
                    ->line('Arrival Time: ' . $this->flight->arrival_time)
                    // ->action('View Flight', url('api/flight/show/' . $this->flight->id))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'flight_id' => $this->flight->id,
            'departure_city' => $this->flight->departureCity->name,
            'arrival_city' => $this->flight->arrivalCity->name,
            'departure_time' => $this->flight->departure_time,
            'arrival_time' => $this->flight->arrival_time,
        ];
    }
}
