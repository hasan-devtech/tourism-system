<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "name"=> $this->name,
            "email"=>$this->email,
            "wallet"=>$this->wallet,
            "token"=>$this->token,
            "role_id"=>$this->role->id,
            "role"=>$this->role->name
        ];
    }
}
