<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttestationRequest extends Model
{
    // تفعيل ميزة الحذف الناعم اللي انطلبت بالـ (System Core Rules)
    use SoftDeletes;


    protected $guarded = [];

  

    // العلاقة مع جدول الشركات
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // العلاقة مع جدول الحالات
    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    // العلاقة مع جدول العملات
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    // العلاقة مع سجل الحركات والتعليقات
    public function historyLogs()
    {
        return $this->hasMany(RequestHistoryLog::class, 'request_id');
    }

    // العلاقة مع جدول التعديلات (Revisions)
    public function revisions()
    {
        return $this->hasMany(RequestRevisionItem::class, 'request_id');
    }
}
