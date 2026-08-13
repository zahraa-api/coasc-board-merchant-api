<?php

namespace App\Models;

use Database\Factories\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['province_id', 'name_ar', 'name_en', 'is_active'])]
class District extends Model
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory;

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function merchants()
    {
        return $this->hasMany(Merchant::class);
    }
}
