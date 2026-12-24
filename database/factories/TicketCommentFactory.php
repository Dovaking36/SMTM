<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketComment>
 */
class TicketCommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
            'body' => fake()->paragraph(),
            'is_internal' => false,
        ];
    }

    public function internal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_internal' => true,
        ]);
    }

    public function forTicket(Ticket $ticket): static
    {
        return $this->state(fn (array $attributes): array => [
            'ticket_id' => $ticket->id,
        ]);
    }
}
