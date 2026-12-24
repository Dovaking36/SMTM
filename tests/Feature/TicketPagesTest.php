<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_create_pages_render(): void
    {
        $this->seed();

        $this->get('/')->assertRedirect('/tickets');
        $this->get('/tickets')->assertOk()->assertSee('Заявки');
        $this->get('/tickets/create')->assertOk()->assertSee('Новая заявка');
    }

    public function test_ticket_can_be_created_commented_and_closed(): void
    {
        $this->seed();

        $user = User::where('email', 'user@example.com')->firstOrFail();
        $statusNew = TicketStatus::where('name', 'New')->firstOrFail();
        $statusClosed = TicketStatus::where('name', 'Closed')->firstOrFail();

        $response = $this->post('/tickets', [
            'title' => 'Принтер не печатает',
            'description' => 'Не отвечает на команды.',
            'requester_id' => $user->id,
            'priority_id' => 2,
        ]);

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(sprintf('TKT-%06d', $ticket->id), $ticket->ticket_number);
        $this->assertSame($statusNew->id, $ticket->status_id);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'status_id',
            'new_value' => 'New',
        ]);

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Принтер не печатает');

        $this->post(route('tickets.comments', $ticket), [
            'body' => 'Внутренняя заметка',
            'user_id' => $user->id,
            'is_internal' => true,
        ])->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(1, TicketComment::where('ticket_id', $ticket->id)->where('is_internal', true)->count());

        $this->patch(route('tickets.status', $ticket), [
            'status_id' => $statusClosed->id,
            'user_id' => $user->id,
        ])->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame($statusClosed->id, $ticket->status_id);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->closed_at);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'status_id',
            'new_value' => 'Closed',
        ]);
    }
}
