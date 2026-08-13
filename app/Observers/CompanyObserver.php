<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\SystemAuditLog;

class CompanyObserver
{
    /**
     * Handle the Company "created" event.
     */
    public function created(Company $company): void
    {
        $this->logAction($company, 'created');
    }

    /**
     * Handle the Company "updated" event.
     */
    public function updated(Company $company): void
    {
        // Don't log if only timestamps changed
        if (empty($company->getChanges()) || (count($company->getChanges()) === 1 && isset($company->getChanges()['updated_at']))) {
            return;
        }

        $this->logAction($company, 'updated');
    }

    /**
     * Handle the Company "deleted" event.
     */
    public function deleted(Company $company): void
    {
        $this->logAction($company, 'deleted');
    }

    /**
     * Log the action to system_audit_logs.
     */
    protected function logAction(Company $company, string $action): void
    {
        $employeeId = null;
        if (auth()->guard('admin')->check()) {
            $employeeId = auth()->guard('admin')->id();
        }

        $oldValues = $action === 'created' ? null : $company->getOriginal();
        $newValues = $action === 'deleted' ? null : $company->getAttributes();

        SystemAuditLog::create([
            'auditable_type' => get_class($company),
            'auditable_id' => $company->id,
            'action' => $action,
            'employee_id' => $employeeId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
