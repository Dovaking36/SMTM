<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\TicketStatus;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketStatus>
 */
class TicketStatusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
            'is_closed' => false,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_closed' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
