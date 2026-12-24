<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'ticket_number' => 'TST-'.Str::ulid(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'department_id' => null,
            'category_id' => null,
            'priority_id' => TicketPriority::factory(),
            'status_id' => TicketStatus::factory(),
            'asset_id' => null,
            'sla_policy_id' => null,
            'first_response_at' => null,
            'resolved_at' => null,
            'closed_at' => null,
        ];
    }

    public function assignedTo(User $assignee): static
    {
        return $this->state(fn (array $attributes): array => [
            'assignee_id' => $assignee->id,
        ]);
    }

    public function withStatus(TicketStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_id' => $status->id,
        ]);
    }

    public function forRequester(User $requester): static
    {
        return $this->state(fn (array $attributes): array => [
            'requester_id' => $requester->id,
        ]);
    }
}
