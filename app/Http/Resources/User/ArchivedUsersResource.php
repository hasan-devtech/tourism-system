<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;

class ArchivedUsersResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'original_user_id' => $this->original_user_id,
            'name' => $this->name,
            'archived_email' =>  $this->email,
            'total_money' => $this->total_money,  
            'total_refunded_amount' =>$this->total_refunded_amount,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
