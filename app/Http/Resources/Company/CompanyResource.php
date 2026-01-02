<?php

namespace App\Http\Resources\Company;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role->name,
            "Date Registered"=>$this->formatted_date,
            'active' => $this->active,
            'email' => $this->when($this->email,$this->email),
            'phone_number' => $this->when($this->phone_number,$this->phone_number),
            'commercial_register_file' => $this->when($this->commercial_register_file,$this->commercial_register_file ? URL::route('files.commercial_register.show', ['path' => $this->commercial_register_file]) : null),
        ];
    }
}
