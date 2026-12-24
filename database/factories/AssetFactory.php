<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'asset_tag' => strtoupper(fake()->unique()->bothify('AST-####-??')),
            'type' => fake()->randomElement(['Laptop', 'Desktop', 'Monitor', 'Printer']),
            'name' => fake()->words(3, true),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN-##########')),
            'manufacturer' => fake()->company(),
            'model' => fake()->bothify('Model-###?'),
            'user_id' => null,
            'department_id' => null,
            'status' => 'In stock',
            'purchase_date' => fake()->date(),
            'warranty_until' => fake()->date(),
        ];
    }

    public function assignedTo(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->id,
            'status' => 'In use',
        ]);
    }

    public function inDepartment(Department $department): static
    {
        return $this->state(fn (array $attributes): array => [
            'department_id' => $department->id,
        ]);
    }
}
