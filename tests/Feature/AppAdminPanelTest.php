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
use Illuminate\Support\Facades\Hash;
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

    public function test_filters_work_across_all_companies(): void
    {
        $defaultTicket = $this->createDefaultTicket();
        [$company, $foreignTicket] = $this->createForeignTicket();
        $this->clearCompanyContext();

        // «New» — статус есть у обеих компаний: должны показаться обе заявки.
        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['status' => 'New']))
            ->assertOk()
            ->assertSee($foreignTicket->title)
            ->assertSee($defaultTicket->title);

        $foreignTicket->update([
            'status_id' => TicketStatus::where('name', 'ForeignOnly')->value('id'),
        ]);

        // Статус только чужой компании.
        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['status' => 'ForeignOnly']))
            ->assertOk()
            ->assertSee($foreignTicket->title)
            ->assertDontSee($defaultTicket->title);

        // «Normal» — приоритет есть у обеих компаний: обе заявки.
        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['priority' => 'Normal']))
            ->assertOk()
            ->assertSee($foreignTicket->title)
            ->assertSee($defaultTicket->title);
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

    public function test_app_admin_can_sort_all_tickets_by_priority(): void
    {
        $this->createDefaultTicket();

        $this->useDefaultCompany();
        $requester = User::where('email', 'user@example.com')->firstOrFail();

        app(TicketService::class)->create([
            'title' => 'Критический тикет',
            'description' => 'Описание',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Critical')->value('id'),
        ], $requester);

        $company = Company::factory()->create(['name' => 'ForeignCo']);

        app(CompanyContext::class)->run($company, function (): void {
            TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
            TicketPriority::factory()->create(['name' => 'Low', 'level' => 1]);

            $requester = User::factory()->create([
                'role_id' => Role::where('name', Role::USER)->value('id'),
            ]);

            app(TicketService::class)->create([
                'title' => 'Зарубежный низкий тикет',
                'description' => 'Описание',
                'requester_id' => $requester->id,
                'priority_id' => TicketPriority::where('name', 'Low')->value('id'),
            ], $requester);
        });

        $this->clearCompanyContext();

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['sort' => 'priority_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Критический тикет', 'Тикет основной компании', 'Зарубежный низкий тикет']);

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['sort' => 'priority_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Зарубежный низкий тикет', 'Тикет основной компании', 'Критический тикет']);
    }

    public function test_app_admin_can_sort_all_tickets_by_status(): void
    {
        $closedTicket = $this->createDefaultTicket();

        $this->useDefaultCompany();
        $requester = User::where('email', 'user@example.com')->firstOrFail();

        $newTicket = app(TicketService::class)->create([
            'title' => 'Новый тикет',
            'description' => 'Описание',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
        ], $requester);

        $closedTicket->update([
            'status_id' => TicketStatus::where('name', 'Closed')->value('id'),
        ]);

        $this->clearCompanyContext();

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['sort' => 'status_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Новый тикет', 'Тикет основной компании']);

        $this->actingAs($this->appAdmin())
            ->get(route('admin.tickets.index', ['sort' => 'status_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Тикет основной компании', 'Новый тикет']);
    }

    public function test_app_admin_without_company_gets_admin_panel_after_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'root@example.com',
            'password_hash' => Hash::make('password'),
            'role_id' => Role::where('name', Role::APP_ADMIN)->value('id'),
            'company_id' => null,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => 'root@example.com',
            'password' => 'password',
        ])->assertRedirect(route('tickets.index'));

        $this->get(route('tickets.index'))
            ->assertRedirect(route('admin.tickets.index'));

        $this->get(route('account.no-company'))
            ->assertRedirect(route('admin.tickets.index'));

        $this->get(route('admin.tickets.index'))
            ->assertOk();

        $this->assertNotNull($admin->refresh()->last_login_at);
    }

    public function test_app_admin_without_company_can_manage_companies(): void
    {
        $admin = User::factory()->create([
            'email' => 'root@example.com',
            'role_id' => Role::where('name', Role::APP_ADMIN)->value('id'),
            'company_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('companies.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk();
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
