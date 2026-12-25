<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::APP_ADMIN => 'Администратор приложения',
            Role::ADMIN => 'Администратор компании',
            Role::EMPLOYEE => 'Сотрудник',
            Role::USER => 'Пользователь',
        ];

        foreach ($roles as $name => $description) {
            Role::updateOrCreate(['name' => $name], ['description' => $description]);
        }

        $company = Company::firstOrCreate(
            ['name' => 'SMTM'],
            ['is_active' => true],
        );

        app(CompanyContext::class)->run($company, function () use ($company): void {
            $statuses = [
                ['name' => 'New', 'sort_order' => 1, 'is_closed' => false],
                ['name' => 'Open', 'sort_order' => 2, 'is_closed' => false],
                ['name' => 'In Progress', 'sort_order' => 3, 'is_closed' => false],
                ['name' => 'Pending', 'sort_order' => 4, 'is_closed' => false],
                ['name' => 'Resolved', 'sort_order' => 5, 'is_closed' => false],
                ['name' => 'Closed', 'sort_order' => 6, 'is_closed' => true],
                ['name' => 'Cancelled', 'sort_order' => 7, 'is_closed' => true],
            ];

            foreach ($statuses as $status) {
                TicketStatus::firstOrCreate(['name' => $status['name']], $status);
            }

            $priorities = [
                ['name' => 'Low', 'level' => 1],
                ['name' => 'Normal', 'level' => 2],
                ['name' => 'High', 'level' => 3],
                ['name' => 'Critical', 'level' => 4],
            ];

            foreach ($priorities as $priority) {
                TicketPriority::firstOrCreate(['name' => $priority['name']], $priority);
            }

            $categories = [
                ['name' => 'Hardware', 'parent' => null],
                ['name' => 'Laptop', 'parent' => 'Hardware'],
                ['name' => 'Software', 'parent' => null],
                ['name' => 'Windows', 'parent' => 'Software'],
                ['name' => 'Network', 'parent' => null],
                ['name' => 'Wi-Fi', 'parent' => 'Network'],
            ];

            foreach ($categories as $category) {
                $parentId = $category['parent'] === null
                    ? null
                    : TicketCategory::where('name', $category['parent'])->whereNull('parent_id')->value('id');

                TicketCategory::firstOrCreate([
                    'name' => $category['name'],
                    'parent_id' => $parentId,
                ]);
            }

            $accounts = [
                [
                    'email' => 'admin@example.com',
                    'role' => Role::APP_ADMIN,
                    'name' => 'Demo App Admin',
                ],
                [
                    'email' => 'company@example.com',
                    'role' => Role::ADMIN,
                    'name' => 'Demo Company Admin',
                ],
                [
                    'email' => 'agent@example.com',
                    'role' => Role::EMPLOYEE,
                    'name' => 'Demo Employee',
                ],
                [
                    'email' => 'user@example.com',
                    'role' => Role::USER,
                    'name' => 'Demo User',
                ],
            ];

            foreach ($accounts as $account) {
                $user = User::withoutGlobalScope(CompanyScope::class)->updateOrCreate(
                    ['email' => $account['email']],
                    [
                        'role_id' => Role::where('name', $account['role'])->value('id'),
                        'name' => $account['name'],
                        'password_hash' => Hash::make('password'),
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );

                $user->companies()->syncWithoutDetaching([$company->id]);
            }
        });
    }
}
