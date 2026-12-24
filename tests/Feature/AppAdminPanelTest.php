<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/tickets')->assertRedirect(route('login'));
    }

    public function test_non_app_admin_users_are_forbidden(): void
    {
        foreach (['user@example.com', 'agent@example.com', 'company@example.com'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('admin.tickets.index'))
                ->assertForbidden();
        }
    }

    public function test_app_admin_sees_tickets_of_all_companies(): void
    {
        $defaultTicket = $this->createDefaultTicket();
        [$company, $foreignTicket] = $this->createForeignTicket();
        $this->clearCompanyContext();

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee($defaultTicket->title)
            ->assertSee($foreignTicket->title)
            ->assertSee('SMTM')
            ->assertSee($company->name);

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['company_id' => $company->id]))
            ->assertOk()
            ->assertSee($foreignTicket->title)
            ->assertDontSee($defaultTicket->title);
    }

    public function test_app_admin_can_view_foreign_ticket_details(): void
    {
        [$company, $ticket, $agent] = $this->createForeignTicket();

        app(CompanyContext::class)->run($company, function () use ($ticket, $agent): void {
            app(TicketService::class)->addComment($ticket, $agent, 'Секретная заметка', true);
        });
        $this->clearCompanyContext();

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->title)
            ->assertSee('Секретная заметка')
            ->assertSee('История изменений');
    }

    public function test_non_app_admin_cannot_open_admin_ticket_view(): void
    {
        $ticket = $this->createDefaultTicket();
        $this->clearCompanyContext();
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user)
            ->get(route('admin.tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_status_and_priority_options_are_scoped_to_selected_company(): void
    {
        $this->createDefaultTicket();
        [$company] = $this->createForeignTicket();
        $this->clearCompanyContext();

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['company_id' => $company->id]))
            ->assertOk()
            ->assertSee('ForeignOnly')
            ->assertDontSee('Closed');

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['company_id' => Company::where('name', 'SMTM')->value('id')]))
            ->assertOk()
            ->assertDontSee('ForeignOnly')
            ->assertSee('Closed');
    }

    private function appAdmin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function createDefaultTicket(): Ticket
    {
        $this->useDefaultCompany();
        $requester = User::where('email', 'user@example.com')->firstOrFail();

        return app(TicketService::class)->create([
            'title' => 'Тикет основной компании',
            'description' => 'Описание',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
        ], $requester);
    }

    /**
     * @return array{0: Company, 1: Ticket, 2: User}
     */
    private function createForeignTicket(): array
    {
        $company = Company::factory()->create(['name' => 'ForeignCo']);

        [$ticket, $agent] = app(CompanyContext::class)->run($company, function (): array {
            TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
            TicketStatus::factory()->create(['name' => 'ForeignOnly', 'sort_order' => 2]);
            TicketPriority::factory()->create(['name' => 'Normal', 'level' => 2]);

            $requester = User::factory()->create([
                'role_id' => Role::where('name', Role::USER)->value('id'),
            ]);
            $agent = User::factory()->create([
                'role_id' => Role::where('name', Role::EMPLOYEE)->value('id'),
            ]);

            $ticket = app(TicketService::class)->create([
                'title' => 'Тикет чужой компании',
                'description' => 'Описание',
                'requester_id' => $requester->id,
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
            ], $requester);

            return [$ticket, $agent];
        });

        return [$company, $ticket, $agent];
    }
}
