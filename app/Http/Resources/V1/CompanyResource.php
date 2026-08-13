<?php

namespace App\Http\Resources\V1;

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
            'id' => $this->id,
            'company_name' => $this->company_name,
            'importer_code' => $this->importer_code,
            'district' => new DistrictResource($this->whenLoaded('district')),
            'is_verified' => (bool) $this->is_verified,
            'version' => $this->version,
            'created_at' => $this->created_at,
            'import_license' => new CompanyDocumentResource($this->whenLoaded('importLicense')),
        ];
    }
}
