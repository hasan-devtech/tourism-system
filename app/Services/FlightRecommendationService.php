<?php
namespace App\Services;

use App\Models\User;
use App\Models\Flight;

class FlightRecommendationService
{
    public function recommendFlights(User $user)
    {
        // Get user's flight bookings
        $flightBookings = $user->bookings()
            ->where('bookable_type', Flight::class)
            ->with([
                'bookable.departureCity', 
                'bookable.arrivalCity', 
                'items.itemable', // Eager load the related food items via booking_items
                'items' // Eager load the booking items for seat class analysis
            ])
            ->get();

        // Analyze preferred departure and arrival cities
        $preferredDepartureCities = $flightBookings->groupBy('bookable.departure_city_id')
            ->sortByDesc(fn($group) => $group->count())
            ->keys()
            ->toArray();

        $preferredArrivalCities = $flightBookings->groupBy('bookable.arrival_city_id')
            ->sortByDesc(fn($group) => $group->count())
            ->keys()
            ->toArray();

        // Analyze preferred foods
        $preferredFoodIds = $flightBookings->flatMap(function ($booking) {
            return $booking->items->filter(function ($item) {
                return $item->itemable_type === \App\Models\FlightFood::class;
            })->pluck('itemable_id');
        })->countBy()
        ->sortDesc()
        ->keys()
        ->toArray();

        // Analyze preferred seat classes
        $preferredSeatClasses = $flightBookings->pluck('seat_class')
            ->countBy()
            ->sortDesc()
            ->keys()
            ->toArray();


        // Find upcoming flights that match the user's preferences
        $recommendedFlights = Flight::whereIn('departure_city_id', $preferredDepartureCities)
            ->whereIn('arrival_city_id', $preferredArrivalCities)
            ->whereHas('foods', function ($query) use ($preferredFoodIds) {
                $query->whereIn('food_id', $preferredFoodIds); // Match preferred food items
            })
            ->whereHas('seats', function ($query) use ($preferredSeatClasses) {
                $query->whereIn('class', $preferredSeatClasses)
                      ->where('is_booked', false); // Match seat classes and ensure availability
            })
            ->where('departure_time', '>', now())
            ->where("active",1)
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        return $recommendedFlights;
    }
}
