<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuperAdminResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" =>$this->id,
            "name"=> $this->name,
            "email"=>$this->email,
            "role"=>$this->role->name,
            "wallet"=>$this->wallet,
            "Date Added"=>$this->formatted_date
        ];
    }
}
