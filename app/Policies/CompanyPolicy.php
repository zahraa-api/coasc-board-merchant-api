<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Merchant;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanyPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the merchant can view any companies.
     */
    public function viewAny(Merchant $merchant): bool
    {
        return true; // Scoped by controller query
    }

    /**
     * Determine whether the merchant can view the company.
     */
    public function view(Merchant $merchant, Company $company): bool
    {
        return $company->merchant_id === $merchant->id;
    }

    /**
     * Determine whether the merchant can create companies.
     */
    public function create(Merchant $merchant): bool
    {
        return true;
    }

    /**
     * Determine whether the merchant can update the company.
     */
    public function update(Merchant $merchant, Company $company): bool
    {
        return $company->merchant_id === $merchant->id;
    }

    /**
     * Determine whether the merchant can delete the company.
     */
    public function delete(Merchant $merchant, Company $company): bool
    {
        return $company->merchant_id === $merchant->id;
    }
}
