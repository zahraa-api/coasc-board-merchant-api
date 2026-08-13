<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AttestationRequest;
use App\Models\Setting;

class AttestationRequestPolicy
{
    public function update(User $merchant, AttestationRequest $request): bool
    {
        if ($request->merchant_id !== $merchant->id) {
            return false;
        }

        if ($request->is_paid) {
            return (bool) $request->status->can_edit_data;
        }

        $editableStatusIds = Setting::where('key', 'editable_status_ids')->value('value') ?? [];

        return in_array($request->status_id, $editableStatusIds) || $request->status->can_edit_data;
    }

    public function delete(User $merchant, AttestationRequest $request): bool
    {
        if ($request->merchant_id !== $merchant->id) {
            return false;
        }

        if ($request->is_paid) {
            return false;
        }

        $deletableStatusIds = Setting::where('key', 'deletable_status_ids')->value('value') ?? [];

        return in_array($request->status_id, $deletableStatusIds);
    }
}
