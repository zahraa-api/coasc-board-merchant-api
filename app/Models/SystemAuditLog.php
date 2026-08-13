<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['auditable_type', 'auditable_id', 'action', 'employee_id', 'old_values', 'new_values', 'ip_address', 'user_agent'])]
class SystemAuditLog extends Model
{
    public function auditable()
    {
        return $this->morphTo();
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
