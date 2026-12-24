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

    public function create(User $user): bool
    {
        return $user->isAppAdmin();
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isAppAdmin();
    }

    public function delete(User $user, Company $company): bool
    {
        return false;
    }
}
