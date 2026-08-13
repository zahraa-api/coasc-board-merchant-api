<?php

namespace App\Observers;

use App\Models\Merchant;
use App\Models\SystemAuditLog;

class MerchantObserver
{
    /**
     * Handle the Merchant "created" event.
     */
    public function created(Merchant $merchant): void
    {
        $this->logAction($merchant, 'created');
    }

    /**
     * Handle the Merchant "updated" event.
     */
    public function updated(Merchant $merchant): void
    {
        // Don't log if only timestamps changed
        if (empty($merchant->getChanges()) || (count($merchant->getChanges()) === 1 && isset($merchant->getChanges()['updated_at']))) {
            return;
        }

        $this->logAction($merchant, 'updated');
    }

    /**
     * Handle the Merchant "deleted" event.
     */
    public function deleted(Merchant $merchant): void
    {
        $this->logAction($merchant, 'deleted');
    }

    /**
     * Log the action to system_audit_logs.
     */
    protected function logAction(Merchant $merchant, string $action): void
    {
        // Only log if triggered by an authenticated employee in the admin guard
        // (If the merchant changes their own profile, we might not want to log it in system_audit_logs,
        // or we log it with employee_id = null. But usually system_audit_logs are for admins.)
        $employeeId = null;
        if (auth()->guard('admin')->check()) {
            $employeeId = auth()->guard('admin')->id();
        }

        $oldValues = $action === 'created' ? null : $merchant->getOriginal();
        $newValues = $action === 'deleted' ? null : $merchant->getAttributes();

        // If an unblock reason was provided during the update, inject it into new_values
        if (isset($merchant->audit_unblock_reason)) {
            $newValues['unblock_reason'] = $merchant->audit_unblock_reason;
        }

        SystemAuditLog::create([
            'auditable_type' => get_class($merchant),
            'auditable_id' => $merchant->id,
            'action' => $action,
            'employee_id' => $employeeId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
