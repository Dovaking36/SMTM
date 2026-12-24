<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CompanySlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_company_admin_can_add_sla_policy(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.sla.store', $company), [
                'name' => 'Стандарт',
                'response_time_minutes' => 60,
                'resolution_time_minutes' => 480,
            ])
            ->assertRedirect(route('companies.sla', $company));

        $this->assertDatabaseHas('sla_policies', [
            'company_id' => $company->id,
            'name' => 'Стандарт',
            'response_time_minutes' => 60,
        ]);
    }

    public function test_sla_policy_name_must_be_unique_within_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        SlaPolicy::factory()->create(['name' => 'Стандарт']);

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.sla.store', $company), [
                'name' => 'Стандарт',
                'response_time_minutes' => 60,
                'resolution_time_minutes' => 480,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_ticket_created_with_sla_policy_gets_deadlines(): void
    {
        $policy = SlaPolicy::factory()->create([
            'name' => 'Стандарт',
            'response_time_minutes' => 60,
            'resolution_time_minutes' => 480,
        ]);

        $this->actingAs($this->agent())
            ->post(route('tickets.store'), [
                'title' => 'Заявка со SLA',
                'description' => 'Описание',
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
                'sla_policy_id' => $policy->id,
            ])
            ->assertRedirect();

        $ticket = Ticket::latest('id')->firstOrFail();

        $this->assertSame($policy->id, $ticket->sla_policy_id);
        $this->assertTrue($ticket->first_response_due_at->equalTo($ticket->created_at->copy()->addMinutes(60)));
        $this->assertTrue($ticket->resolution_due_at->equalTo($ticket->created_at->copy()->addMinutes(480)));
    }

    public function test_changing_sla_policy_recomputes_deadlines(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 25, 12, 0, 0));

        $first = SlaPolicy::factory()->create([
            'name' => 'Быстрая',
            'response_time_minutes' => 30,
            'resolution_time_minutes' => 240,
        ]);
        $second = SlaPolicy::factory()->create([
            'name' => 'Медленная',
            'response_time_minutes' => 120,
            'resolution_time_minutes' => 960,
        ]);

        $agent = $this->agent();
        $ticket = app(TicketService::class)->create([
            'title' => 'Тикет',
            'description' => 'Описание',
            'requester_id' => $this->requester()->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
            'sla_policy_id' => $first->id,
        ], $agent);

        $this->assertTrue($ticket->first_response_due_at->equalTo($ticket->created_at->copy()->addMinutes(30)));

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), [
                'title' => 'Тикет',
                'description' => 'Описание',
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
                'sla_policy_id' => $second->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();

        $this->assertSame($second->id, $ticket->sla_policy_id);
        $this->assertTrue($ticket->first_response_due_at->equalTo(now()->copy()->addMinutes(120)));
        $this->assertTrue($ticket->resolution_due_at->equalTo(now()->copy()->addMinutes(960)));

        Carbon::setTestNow();
    }

    public function test_overdue_badge_is_shown_when_response_deadline_passed(): void
    {
        $policy = SlaPolicy::factory()->create([
            'name' => 'Стандарт',
            'response_time_minutes' => 60,
            'resolution_time_minutes' => 480,
        ]);

        $agent = $this->agent();
        $ticket = app(TicketService::class)->create([
            'title' => 'Тикет со SLA',
            'description' => 'Описание',
            'requester_id' => $this->requester()->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
            'sla_policy_id' => $policy->id,
        ], $agent);

        $this->travel(61)->minutes();

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Просрочено')
            ->assertSee('Дедлайн ответа');
    }

    public function test_invalid_sla_policy_is_rejected_on_ticket_creation(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'Beta']);
        $foreignPolicy = app(CompanyContext::class)->run($otherCompany, fn (): SlaPolicy => SlaPolicy::factory()->create(['name' => 'Чужая']));

        $this->actingAs($this->agent())
            ->post(route('tickets.store'), [
                'title' => 'Заявка',
                'description' => 'Описание',
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
                'sla_policy_id' => $foreignPolicy->id,
            ])
            ->assertSessionHasErrors('sla_policy_id');
    }

    public function test_employee_cannot_manage_sla_policies(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->agent())
            ->get(route('companies.sla', $company))
            ->assertForbidden();
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }

    private function companyAdmin(): User
    {
        return User::where('email', 'company@example.com')->firstOrFail();
    }
}
