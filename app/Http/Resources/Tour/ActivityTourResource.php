<?php

namespace App\Http\Resources\Tour;

use App\Http\Resources\ActivityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityTourResource extends JsonResource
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
            'tour_id' => $this->tour_id,
            'activity_id' => $this->activity_id,
            'description' => $this->description,
            'activity' => new ActivityResource($this->whenLoaded('activity')),
        ];
    }
}
