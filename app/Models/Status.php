<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    // السماح بإدخال البيانات لكل الحقول
    protected $guarded = [];

    
    public function attestationRequests()
    {
        return $this->hasMany(AttestationRequest::class, 'status_id');
    }
}
