<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\Merchant;
use Illuminate\Auth\Access\HandlesAuthorization;

class MerchantPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Employee $employee): bool
    {
        return $employee->is_active;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Employee $employee, Merchant $merchant): bool
    {
        return $employee->is_active;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(Employee $employee): bool
    {
        return $employee->is_active;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(Employee $employee, Merchant $merchant): bool
    {
        return $employee->is_active;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(Employee $employee, Merchant $merchant): bool
    {
        return $employee->is_active;
    }

    /**
     * Determine whether the user can unblock the model.
     */
    public function unblock(Employee $employee, Merchant $merchant): bool
    {
        return $employee->is_active;
    }
}
