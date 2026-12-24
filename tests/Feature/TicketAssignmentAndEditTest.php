<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAssignmentAndEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_staff_can_assign_ticket_to_employee(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => $agent->id])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('status');

        $this->assertSame($agent->id, $ticket->refresh()->assignee_id);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'field_name' => 'assignee_id',
            'old_value' => null,
            'new_value' => $agent->name,
        ]);
    }

    public function test_staff_can_clear_assignee(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());
        app(TicketService::class)->assign($ticket, $agent, $agent);

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => ''])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertNull($ticket->refresh()->assignee_id);
    }

    public function test_plain_user_cannot_be_assigned(): void
    {
        $agent = $this->agent();
        $requester = $this->requester();
        $ticket = $this->createTicket($requester);

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => $requester->id])
            ->assertSessionHasErrors('assignee_id');

        $this->assertNull($ticket->refresh()->assignee_id);
    }

    public function test_requester_cannot_assign_tickets(): void
    {
        $requester = $this->requester();
        $ticket = $this->createTicket($requester);

        $this->actingAs($requester)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => $this->agent()->id])
            ->assertForbidden();

        $this->assertNull($ticket->refresh()->assignee_id);
    }

    public function test_staff_can_edit_ticket_details(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());
        $high = TicketPriority::where('name', 'High')->firstOrFail();
        $category = TicketCategory::where('name', 'Hardware')->firstOrFail();

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), [
                'title' => 'Новая тема',
                'description' => 'Новое описание',
                'priority_id' => $high->id,
                'category_id' => $category->id,
                'department_id' => '',
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('status');

        $ticket->refresh();

        $this->assertSame('Новая тема', $ticket->title);
        $this->assertSame('Новое описание', $ticket->description);
        $this->assertSame($high->id, $ticket->priority_id);
        $this->assertSame($category->id, $ticket->category_id);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'priority_id',
            'old_value' => 'Normal',
            'new_value' => 'High',
        ]);
    }

    public function test_edit_requires_title_and_valid_priority(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), [
                'title' => '',
                'description' => 'Описание',
                'priority_id' => 999,
            ])
            ->assertSessionHasErrors(['title', 'priority_id']);

        $this->assertSame('Тестовый тикет', $ticket->refresh()->title);
    }

    public function test_requester_cannot_edit_tickets(): void
    {
        $requester = $this->requester();
        $ticket = $this->createTicket($requester);
        $priority = TicketPriority::where('name', 'Normal')->firstOrFail();

        $this->actingAs($requester)
            ->get(route('tickets.edit', $ticket))
            ->assertForbidden();

        $this->actingAs($requester)
            ->patch(route('tickets.update', $ticket), [
                'title' => 'Взломанная тема',
                'description' => 'Описание',
                'priority_id' => $priority->id,
            ])
            ->assertForbidden();

        $this->assertSame('Тестовый тикет', $ticket->refresh()->title);
    }

    public function test_staff_cannot_assign_user_from_another_company(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);
        $otherCompanyUser = app(CompanyContext::class)->run($otherCompany, fn (): User => User::factory()->create([
            'role_id' => Role::where('name', Role::EMPLOYEE)->value('id'),
        ]));

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => $otherCompanyUser->id])
            ->assertSessionHasErrors('assignee_id');

        $this->assertNull($ticket->refresh()->assignee_id);
    }

    public function test_staff_sees_assign_controls_and_requester_does_not(): void
    {
        $agent = $this->agent();
        $requester = $this->requester();
        $ticket = $this->createTicket($requester);

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Назначьте сотрудника')
            ->assertSee(route('tickets.assign', $ticket))
            ->assertSee(route('tickets.edit', $ticket));

        $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Назначьте сотрудника')
            ->assertDontSee(route('tickets.assign', $ticket))
            ->assertDontSee(route('tickets.edit', $ticket));
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }

    private function createTicket(User $requester): Ticket
    {
        return app(TicketService::class)->create([
            'title' => 'Тестовый тикет',
            'description' => 'Описание тестового тикета',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
        ], $requester);
    }
}
