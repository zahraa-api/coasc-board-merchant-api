<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MerchantResource extends JsonResource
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
            'phone_prefix' => $this->phone_prefix,
            'phone' => $this->phone,
            'province' => new ProvinceResource($this->whenLoaded('province')),
            'district' => new DistrictResource($this->whenLoaded('district')),
            'address_details' => $this->address_details,
            'is_active' => (bool) $this->is_active,
            'is_blocked' => (bool) $this->is_blocked,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
        ];
    }
}
