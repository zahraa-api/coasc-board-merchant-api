<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'merchant_id', 'parent_company_id', 'company_name',
    'importer_code', 'district_id', 'is_verified',
    'version', 'is_archived',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, SoftDeletes;

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function parentCompany()
    {
        return $this->belongsTo(self::class, 'parent_company_id');
    }

    public function revisions()
    {
        return $this->hasMany(self::class, 'parent_company_id');
    }

    public function documents()
    {
        return $this->hasMany(CompanyDocument::class);
    }

    public function importLicense()
    {
        return $this->hasOne(CompanyDocument::class)->where('document_type', 'import_license')->latestOfMany();
    }

    /**
     * Scope to only active (non-archived, non-deleted) companies.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_archived', false);
    }

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'is_archived' => 'boolean',
            'version' => 'integer',
        ];
    }
}
