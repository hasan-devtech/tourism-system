<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;

class UserResource extends JsonResource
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
            "wallet" =>$this->wallet,
            "gender"=>$this->gender,
            "preferred_currency" =>$this->preferred_currency,
            "birth date"=>$this->birth_date ?: null,
            "age"=>$this->age,
            "token"=>$this->token,
            'avatar_url' => $this->getFirstMediaUrl('avatar') ?: null,
            "expired_after"=>Config::get('sanctum.expiration')
        ];
    }
}
