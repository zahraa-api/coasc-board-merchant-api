<?php

namespace App\Models;

use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name', 'email', 'phone_prefix', 'phone',
    'province_id', 'district_id', 'address_details',
    'is_active', 'is_blocked', 'last_login_at',
    'blocked_at', 'blocked_reason', 'unblocked_by_employee_id',
])]
class Merchant extends Authenticatable
{
    /** @use HasFactory<MerchantFactory> */
    use HasApiTokens, HasFactory, SoftDeletes;

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function loginLogs()
    {
        return $this->hasMany(MerchantLoginLog::class);
    }

    public function companies()
    {
        return $this->hasMany(Company::class);
    }

    public function unblockedByEmployee()
    {
        return $this->belongsTo(Employee::class, 'unblocked_by_employee_id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_blocked' => 'boolean',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
        ];
    }
}
