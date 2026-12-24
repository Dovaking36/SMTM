<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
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

        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user);

        $this->get('/')->assertRedirect('/tickets');
        $this->get('/tickets')->assertOk()->assertSee('Заявки');
        $this->get('/tickets/create')->assertOk()->assertSee('Новая заявка');
    }

    public function test_ticket_can_be_created_commented_and_closed(): void
    {
        $this->seed();

        $requester = User::where('email', 'user@example.com')->firstOrFail();
        $agent = User::where('email', 'agent@example.com')->firstOrFail();
        $statusNew = TicketStatus::where('name', 'New')->firstOrFail();
        $statusClosed = TicketStatus::where('name', 'Closed')->firstOrFail();

        $response = $this->actingAs($requester)->post('/tickets', [
            'title' => 'Принтер не печатает',
            'description' => 'Не отвечает на команды.',
            'priority_id' => 2,
        ]);

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(sprintf('TKT-%06d', $ticket->id), $ticket->ticket_number);
        $this->assertSame($statusNew->id, $ticket->status_id);
        $this->assertSame($requester->id, $ticket->requester_id);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'user_id' => $requester->id,
            'field_name' => 'status_id',
            'new_value' => 'New',
        ]);

        $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Принтер не печатает')
            ->assertDontSee('Сменить статус');

        $this->actingAs($agent)
            ->post(route('tickets.comments', $ticket), [
                'body' => 'Внутренняя заметка',
                'is_internal' => true,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(1, TicketComment::where('ticket_id', $ticket->id)->where('is_internal', true)->count());

        $this->actingAs($agent)
            ->patch(route('tickets.status', $ticket), [
                'status_id' => $statusClosed->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame($statusClosed->id, $ticket->status_id);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->closed_at);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'field_name' => 'status_id',
            'new_value' => 'Closed',
        ]);
        $this->assertSame(2, TicketHistory::where('ticket_id', $ticket->id)->count());

        $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Closed')
            ->assertDontSee('Внутренняя заметка')
            ->assertDontSee('История изменений');
    }

    public function test_requester_is_always_the_creator_even_if_requester_id_is_posted(): void
    {
        $this->seed();

        $agent = User::where('email', 'agent@example.com')->firstOrFail();
        $otherUser = User::where('email', 'company@example.com')->firstOrFail();

        $this->actingAs($agent)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertDontSee('Заявитель');

        $this->actingAs($agent)
            ->post(route('tickets.store'), [
                'title' => 'Заявка от сотрудника',
                'description' => 'Описание',
                'requester_id' => $otherUser->id,
                'priority_id' => 2,
            ])
            ->assertRedirect();

        $ticket = Ticket::latest('id')->firstOrFail();

        $this->assertSame($agent->id, $ticket->requester_id);
        $this->assertNotSame($otherUser->id, $ticket->requester_id);
    }
}
