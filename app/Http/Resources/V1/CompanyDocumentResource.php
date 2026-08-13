<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyDocumentResource extends JsonResource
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
            'document_type' => $this->document_type,
            'file_path' => $this->file_path,
            'company_class' => $this->company_class,
            'license_holder_name' => $this->license_holder_name,
            'issue_date' => $this->issue_date,
            'expiry_date' => $this->expiry_date,
            'ai_confidence_score' => $this->ai_confidence_score,
            'created_at' => $this->created_at,
        ];
    }
}
