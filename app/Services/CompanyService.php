<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Role;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    public function __construct(private readonly CompanyContext $context) {}

    /**
     * @param  array{name: string, is_active?: bool}  $data
     */
    public function create(array $data, ?User $owner = null): Company
    {
        return DB::transaction(function () use ($data, $owner): Company {
            $company = Company::query()->create([
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
                'owner_id' => $owner?->id,
            ]);

            $this->context->run($company, function (): void {
                $this->seedDefaultDictionaries();
            });

            if ($owner !== null) {
                $adminRoleId = Role::query()->where('name', Role::ADMIN)->value('id');
                $owner->companies()->syncWithoutDetaching([$company->id]);

                DB::table('users')->where('id', $owner->id)->update([
                    'company_id' => $company->id,
                    'role_id' => $adminRoleId ?? $owner->role_id,
                ]);
            }

            return $company->refresh();
        });
    }

    /**
     * @param  array{name?: string, is_active?: bool}  $data
     */
    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company->refresh();
    }

    private function seedDefaultDictionaries(): void
    {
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
                : TicketCategory::query()->where('name', $category['parent'])->whereNull('parent_id')->value('id');

            TicketCategory::query()->firstOrCreate([
                'name' => $category['name'],
                'parent_id' => $parentId,
            ]);
        }
    }
}
