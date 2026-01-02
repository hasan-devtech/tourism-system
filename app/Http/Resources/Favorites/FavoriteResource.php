<?php

namespace App\Http\Resources\Favorites;

use App\Http\Resources\Flight\FlightSummaryResource;
use App\Http\Resources\Tour\TourSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FavoriteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'favoritable_type' => $this->getSimplifiedFavoritableType(),
            'favoritable_id' => $this->favoritable_id,
            'favoritable' => $this->whenLoaded('favoritable', function () {
                return $this->loadFavoritableResource();
            }),
            'Date Added Favorite' => $this->formatted_date
        ];
    }

    private function getSimplifiedFavoritableType()
    {
        $types = [
            \App\Models\Flight::class => 'flight',
            \App\Models\Tour::class => 'tour',
        ];

        return $types[$this->favoritable_type] ?? 'unknown';
    }

    private function loadFavoritableResource()
    {
        if ($this->favoritable_type == \App\Models\Flight::class) {
            return new FlightSummaryResource($this->favoritable);
        }
        elseif ($this->favoritable_type == \App\Models\Tour::class) {
                return new TourSummaryResource($this->favoritable);
            }
        return null;
    }
}
