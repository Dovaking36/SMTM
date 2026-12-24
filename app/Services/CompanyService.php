<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Database\Seeders\CompanyDictionarySeeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CompanyService
{
    public function createForOwner(User $owner, string $name): Company
    {
        $owner = User::query()->findOrFail($owner->getKey());

        if ($owner->company_id !== null || $owner->isPlatformAdmin()) {
            throw new InvalidArgumentException('This user cannot create a company.');
        }

        $adminRoleId = Role::query()->where('name', Role::ADMIN)->value('id');

        if ($adminRoleId === null) {
            throw new InvalidArgumentException('A valid admin role is required.');
        }

        return DB::transaction(function () use ($owner, $name, $adminRoleId): Company {
            $company = Company::query()->create([
                'name' => $name,
                'owner_id' => $owner->getKey(),
                'is_active' => true,
            ]);

            return app(CompanyContext::class)->run($company, function () use ($company, $owner, $adminRoleId): Company {
                $owner->update([
                    'company_id' => $company->getKey(),
                    'role_id' => $adminRoleId,
                ]);

                (new CompanyDictionarySeeder)->run();

                return $company;
            });
        });
    }

    public function addMemberByEmail(Company $company, string $email, string $roleName): User
    {
        $roleId = Role::query()->where('name', $roleName)->value('id');

        if ($roleId === null) {
            throw new InvalidArgumentException('Неизвестная роль пользователя.');
        }

        $member = User::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('email', mb_strtolower(trim($email)))
            ->first();

        if ($member === null) {
            throw new InvalidArgumentException('Пользователь с таким email ещё не зарегистрирован.');
        }

        if ($member->company_id !== null) {
            throw new InvalidArgumentException('Пользователь уже состоит в компании.');
        }

        if (! $member->is_active || $member->isPlatformAdmin()) {
            throw new InvalidArgumentException('Этот аккаунт нельзя добавить в компанию.');
        }

        return DB::transaction(function () use ($member, $company, $roleId): User {
            $member->update([
                'company_id' => $company->getKey(),
                'role_id' => $roleId,
            ]);

            return $member->refresh();
        });
    }
}
