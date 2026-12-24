<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\SlaPolicy;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlaPolicy>
 */
class SlaPolicyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'response_time_minutes' => fake()->randomElement([15, 30, 60, 120]),
            'resolution_time_minutes' => fake()->randomElement([240, 480, 1440, 2880]),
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
