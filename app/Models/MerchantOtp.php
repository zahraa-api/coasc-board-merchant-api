<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'identifier', 'otp_code', 'action_type',
    'attempts_count', 'max_attempts', 'is_used', 'expires_at',
])]
class MerchantOtp extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_used' => 'boolean',
        ];
    }
}
