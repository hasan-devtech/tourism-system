<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;

class UserSocial extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            "token"=>$this->token,
            'avatar_url' => $this->getFirstMediaUrl('avatar') ?: null,
            "expired_after"=>Config::get('sanctum.expiration')
        ];
    }
}
