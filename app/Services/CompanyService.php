<?php

namespace App\Services;

use App\Models\Company;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    public function __construct(private readonly CompanyContext $context) {}

    /**
     * @param  array{name: string, is_active?: bool}  $data
     */
    public function create(array $data): Company
    {
        return DB::transaction(function () use ($data): Company {
            $company = Company::query()->create([
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->context->run($company, function (): void {
                $this->seedDefaultDictionaries();
            });

            return $company;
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
    }
}
