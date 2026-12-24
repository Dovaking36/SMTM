<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAnyRoles(User $user): bool
    {
        return $user->isAppAdmin();
    }

    public function updateRole(User $user, User $target): bool
    {
        return $user->isAppAdmin();
    }

    public function updateCompany(User $user, User $target): bool
    {
        return $user->isAppAdmin();
    }
}
