<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAppAdmin();
    }

    public function view(User $user, Company $company): bool
    {
        return $user->isAppAdmin() || $this->isCompanyAdminOf($user, $company);
    }

    public function create(User $user): bool
    {
        return $user->isAppAdmin() || ($user->is_active && $user->company_id === null);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isAppAdmin() || $this->isCompanyAdminOf($user, $company);
    }

    public function manageDepartments(User $user, Company $company): bool
    {
        return $user->isAppAdmin() || $this->isCompanyAdminOf($user, $company);
    }

    public function manageDictionaries(User $user, Company $company): bool
    {
        return $user->isAppAdmin() || $this->isCompanyAdminOf($user, $company);
    }

    public function delete(User $user, Company $company): bool
    {
        return false;
    }

    private function isCompanyAdminOf(User $user, Company $company): bool
    {
        return $user->isCompanyAdmin()
            && (int) $user->company_id === (int) $company->id
            && $user->companies()->whereKey($company->id)->exists();
    }
}
