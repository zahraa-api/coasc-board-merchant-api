<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'identifier', 'merchant_id', 'is_success', 'failure_reason',
    'latitude', 'longitude', 'location_accuracy',
    'ip_address', 'user_agent',
])]
class MerchantLoginLog extends Model
{
    public const UPDATED_AT = null;

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }
}
