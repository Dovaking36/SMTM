<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketAttachment>
 */
class TicketAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => app(CompanyContext::class)->id() ?? Company::factory(),
            'ticket_id' => Ticket::factory(),
            'comment_id' => null,
            'user_id' => User::factory(),
            'file_name' => fake()->word().'.txt',
            'file_path' => 'tickets/'.fake()->uuid().'.txt',
            'mime_type' => 'text/plain',
            'file_size' => fake()->numberBetween(100, 1_000_000),
        ];
    }

    public function forComment(TicketComment $comment): static
    {
        return $this->state(fn (array $attributes): array => [
            'ticket_id' => $comment->ticket_id,
            'comment_id' => $comment->id,
        ]);
    }
}
