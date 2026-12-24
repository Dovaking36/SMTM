<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'agent', 'user'] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }

        User::firstOrCreate(
            ['email' => 'admin@smtm.local'],
            [
                'company_id' => null,
                'role_id' => Role::where('name', Role::ADMIN)->value('id'),
                'name' => 'Platform Admin',
                'password_hash' => Hash::make('password'),
                'is_active' => true,
                'is_platform_admin' => true,
            ],
        );

        $company = Company::firstOrCreate(
            ['name' => 'SMTM'],
            ['is_active' => true],
        );

        app(CompanyContext::class)->run($company, function (): void {
            (new CompanyDictionarySeeder)->run();

            User::firstOrCreate(
                ['email' => 'user@example.com'],
                [
                    'role_id' => Role::where('name', 'user')->value('id'),
                    'name' => 'Demo User',
                    'password_hash' => Hash::make('password'),
                ],
            );

            User::firstOrCreate(
                ['email' => 'agent@example.com'],
                [
                    'role_id' => Role::where('name', 'agent')->value('id'),
                    'name' => 'Demo Agent',
                    'password_hash' => Hash::make('password'),
                ],
            );
        });
    }
}
