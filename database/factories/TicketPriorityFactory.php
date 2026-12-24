<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\TicketPriority;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketPriority>
 */
class TicketPriorityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
            'level' => fake()->unique()->numberBetween(10, 9999),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
