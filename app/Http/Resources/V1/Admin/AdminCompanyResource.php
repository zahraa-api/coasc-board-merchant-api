<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\CompanyDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminCompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $license = $this->whenLoaded('importLicense');

        return [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'importer_code' => $this->importer_code,
            'version' => $this->version,
            'is_verified' => (bool) $this->is_verified,
            'is_archived' => (bool) $this->is_archived,
            'parent_company_id' => $this->parent_company_id,
            'created_at' => $this->created_at,
            'merchant_id' => $this->merchant_id,
            'merchant_name' => $this->whenLoaded('merchant', fn () => $this->merchant->name),
            'merchant_phone' => $this->whenLoaded('merchant', fn () => $this->merchant->phone),
            'license_holder_name' => $license instanceof CompanyDocument ? $license->license_holder_name : null,
            'expiry_date' => $license instanceof CompanyDocument ? $license->expiry_date : null,
            'file_path' => $license instanceof CompanyDocument ? $license->file_path : null,
        ];
    }
}
