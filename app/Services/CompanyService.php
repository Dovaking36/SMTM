<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Role;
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
}
