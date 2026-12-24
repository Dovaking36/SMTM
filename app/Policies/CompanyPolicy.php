<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active
            && ! $user->isPlatformAdmin()
            && $user->company_id === null;
    }

    public function manage(User $user, Company $company): bool
    {
        return $user->is_active
            && (int) $user->company_id === (int) $company->getKey()
            && ((int) $company->owner_id === (int) $user->getKey() || $user->isAdmin());
    }
}
