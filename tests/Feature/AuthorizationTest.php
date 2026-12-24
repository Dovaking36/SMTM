<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_requester_sees_only_own_tickets(): void
    {
        $requester = $this->requester();
        $otherRequester = $this->createUser(Role::USER);

        $ownTicket = $this->createTicket($requester, 'Мой тикет');
        $this->createTicket($otherRequester, 'Чужой тикет');

        $this->actingAs($requester)
            ->get('/tickets')
            ->assertOk()
            ->assertSee($ownTicket->title)
            ->assertDontSee('Чужой тикет');
    }

    public function test_requester_cannot_view_or_modify_foreign_tickets(): void
    {
        $requester = $this->requester();
        $otherRequester = $this->createUser(Role::USER);
        $agent = $this->agent();
        $ticket = $this->createTicket($otherRequester, 'Чужой тикет');
        $closed = TicketStatus::where('name', 'Closed')->firstOrFail();

        $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();

        $this->actingAs($requester)
            ->post(route('tickets.comments', $ticket), ['body' => 'Взлом'])
            ->assertForbidden();

        $this->actingAs($requester)
            ->patch(route('tickets.status', $ticket), ['status_id' => $closed->id])
            ->assertForbidden();

        $this->assertSame(0, TicketComment::where('ticket_id', $ticket->id)->count());
        $this->assertSame(
            TicketStatus::where('name', 'New')->value('id'),
            $ticket->refresh()->status_id,
        );
        $this->assertNotSame($agent->id, $ticket->assignee_id);
    }

    public function test_requester_sees_public_comments_but_not_internal_comments_or_history(): void
    {
        $requester = $this->requester();
        $agent = $this->agent();
        $service = app(TicketService::class);
        $ticket = $this->createTicket($requester, 'Тикет с комментариями');

        $service->addComment($ticket, $agent, 'Публичный ответ');
        $service->addComment($ticket, $agent, 'Секретная заметка', true);

        $response = $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Публичный ответ')
            ->assertDontSee('Секретная заметка')
            ->assertDontSee('Внутренняя заметка')
            ->assertDontSee('История изменений');

        $loadedTicket = $response->viewData('ticket');

        $this->assertSame(['Публичный ответ'], $loadedTicket->comments->pluck('body')->all());
        $this->assertFalse($loadedTicket->relationLoaded('history'));
    }

    public function test_requester_can_comment_publicly_but_cannot_post_internal_comments(): void
    {
        $requester = $this->requester();
        $otherUser = $this->createUser(Role::USER);
        $ticket = $this->createTicket($requester, 'Тикет заявителя');

        $this->actingAs($requester)
            ->post(route('tickets.comments', $ticket), [
                'body' => 'Публичный комментарий',
                'user_id' => $otherUser->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $comment = TicketComment::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($requester->id, $comment->user_id);
        $this->assertFalse($comment->is_internal);

        $this->actingAs($requester)
            ->post(route('tickets.comments', $ticket), [
                'body' => 'Попытка внутренней заметки',
                'is_internal' => true,
            ])
            ->assertForbidden();

        $this->assertSame(1, TicketComment::where('ticket_id', $ticket->id)->count());
    }

    public function test_requester_cannot_change_status_and_requester_id_is_forced_to_self(): void
    {
        $requester = $this->requester();
        $otherRequester = $this->createUser(Role::USER);
        $closed = TicketStatus::where('name', 'Closed')->firstOrFail();

        $this->actingAs($requester)
            ->post(route('tickets.store'), [
                'title' => 'Новая заявка',
                'description' => 'Описание заявки',
                'requester_id' => $otherRequester->id,
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
            ])
            ->assertRedirect();

        $ticket = Ticket::latest('id')->firstOrFail();
        $this->assertSame($requester->id, $ticket->requester_id);

        $this->actingAs($requester)
            ->patch(route('tickets.status', $ticket), ['status_id' => $closed->id])
            ->assertForbidden();

        $this->assertSame(TicketStatus::where('name', 'New')->value('id'), $ticket->refresh()->status_id);
    }

    public function test_agent_can_manage_tickets_and_actor_is_the_authenticated_user(): void
    {
        $requester = $this->requester();
        $agent = $this->agent();
        $ticket = $this->createTicket($requester, 'Тикет для агента');
        $inProgress = TicketStatus::where('name', 'In Progress')->firstOrFail();

        $this->actingAs($agent)
            ->post(route('tickets.comments', $ticket), [
                'body' => 'Внутренний комментарий агента',
                'is_internal' => true,
                'user_id' => $requester->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $comment = TicketComment::where('ticket_id', $ticket->id)->latest('id')->firstOrFail();
        $this->assertSame($agent->id, $comment->user_id);
        $this->assertTrue($comment->is_internal);

        $this->actingAs($agent)
            ->patch(route('tickets.status', $ticket), [
                'status_id' => $inProgress->id,
                'user_id' => $requester->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame($inProgress->id, $ticket->status_id);
        $this->assertNotNull($ticket->first_response_at);

        $history = TicketHistory::where('ticket_id', $ticket->id)
            ->where('field_name', 'status_id')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($agent->id, $history->user_id);
        $this->assertSame('In Progress', $history->new_value);

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Внутренний комментарий агента')
            ->assertSee('История изменений');
    }

    public function test_company_admin_can_manage_tickets(): void
    {
        $requester = $this->requester();
        $admin = User::where('email', 'company@example.com')->firstOrFail();
        $ticket = $this->createTicket($requester, 'Тикет для админа компании');
        $open = TicketStatus::where('name', 'Open')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Тикет для админа компании');

        $this->actingAs($admin)
            ->patch(route('tickets.status', $ticket), ['status_id' => $open->id])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame($open->id, $ticket->refresh()->status_id);
    }

    public function test_app_admin_can_manage_tickets(): void
    {
        $requester = $this->requester();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $ticket = $this->createTicket($requester, 'Тикет для админа приложения');
        $open = TicketStatus::where('name', 'Open')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Тикет для админа приложения')
            ->assertSee('История изменений');

        $this->actingAs($admin)
            ->patch(route('tickets.status', $ticket), ['status_id' => $open->id])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame($open->id, $ticket->refresh()->status_id);
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }

    private function createUser(string $roleName): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function createTicket(User $requester, string $title): Ticket
    {
        return app(TicketService::class)->create([
            'title' => $title,
            'description' => 'Описание тестового тикета',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
            'category_id' => TicketCategory::where('name', 'Laptop')->value('id'),
        ], $requester);
    }
}
