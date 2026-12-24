<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->clearCompanyContext();
    }

    public function test_guest_is_redirected_to_login_from_admin_area(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/tickets')->assertRedirect(route('login'));
    }

    public function test_company_users_cannot_access_admin_area(): void
    {
        $user = User::query()->where('email', 'user@example.com')->firstOrFail();
        $agent = User::query()->where('email', 'agent@example.com')->firstOrFail();

        $this->useDefaultCompany();
        $companyAdmin = User::factory()->create(['role_id' => Role::where('name', Role::ADMIN)->value('id')]);
        $this->clearCompanyContext();

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($agent)->get('/admin/tickets')->assertForbidden();
        $this->actingAs($companyAdmin)->get('/admin')->assertForbidden();
    }

    public function test_platform_admin_can_login_and_is_redirected_to_admin_area(): void
    {
        $admin = User::query()->where('email', 'admin@smtm.local')->firstOrFail();

        $this->assertTrue($admin->isPlatformAdmin());
        $this->assertNull($admin->company_id);

        $this->post('/login', [
            'email' => 'admin@smtm.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.companies.index'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk()->assertSee('Все компании');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_platform_admin_sees_all_companies_users_and_tickets(): void
    {
        $admin = User::query()->where('email', 'admin@smtm.local')->firstOrFail();
        $defaultCompany = $this->defaultCompany();
        $this->useCompany($defaultCompany);

        $ticketA = app(TicketService::class)->create([
            'title' => 'Заявка компании SMTM',
            'description' => 'Описание',
            'requester_id' => User::query()->where('email', 'user@example.com')->value('id'),
            'priority_id' => TicketPriority::query()->where('name', 'Normal')->value('id'),
        ]);
        $this->clearCompanyContext();

        $companyB = Company::factory()->create(['name' => 'Gamma']);
        $this->useCompany($companyB);
        $statusB = TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
        $priorityB = TicketPriority::factory()->create(['name' => 'Normal', 'level' => 2]);
        $clientB = User::factory()->create([
            'role_id' => Role::query()->where('name', Role::USER)->value('id'),
            'name' => 'Клиент Гамма',
        ]);
        $ticketB = app(TicketService::class)->create([
            'title' => 'Заявка компании Gamma',
            'description' => 'Описание',
            'requester_id' => $clientB->id,
            'priority_id' => $priorityB->id,
        ]);
        app(TicketService::class)->addComment($ticketB, $clientB, 'Внутренняя заметка Gamma', true);
        $this->clearCompanyContext();

        $this->actingAs($admin)
            ->get(route('admin.companies.index'))
            ->assertOk()
            ->assertSee('SMTM')
            ->assertSee('Gamma');

        $this->actingAs($admin)
            ->get(route('admin.companies.show', $companyB))
            ->assertOk()
            ->assertSee('Клиент Гамма')
            ->assertSee('Заявка компании Gamma');

        $this->actingAs($admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Заявка компании SMTM')
            ->assertSee('Заявка компании Gamma');

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticketB))
            ->assertOk()
            ->assertSee('Внутренняя заметка Gamma');

        $this->assertSame($statusB->id, $ticketB->refresh()->status_id);
        $this->assertNotSame($ticketA->company_id, $ticketB->company_id);
        $this->assertSame(1, TicketComment::query()->where('ticket_id', $ticketB->id)->where('is_internal', true)->count());
        $this->assertSame(2, Ticket::query()->count());
    }

    public function test_platform_admin_can_toggle_company_and_user_status(): void
    {
        $admin = User::query()->where('email', 'admin@smtm.local')->firstOrFail();
        $company = Company::factory()->create(['name' => 'Delta']);
        $this->useCompany($company);
        $member = User::factory()->create([
            'role_id' => Role::query()->where('name', Role::AGENT)->value('id'),
        ]);
        $this->clearCompanyContext();

        $this->actingAs($admin)
            ->patch(route('admin.companies.status', $company), ['is_active' => 0])
            ->assertRedirect(route('admin.companies.show', $company));

        $this->assertFalse($company->refresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $member), ['is_active' => 0])
            ->assertRedirect(route('admin.companies.show', $company));

        $this->assertFalse($member->refresh()->is_active);
    }
}
