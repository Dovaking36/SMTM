<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TicketService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_scope_isolates_company_data(): void
    {
        $this->seed();
        $defaultCompany = $this->useDefaultCompany();

        $this->assertSame(4, Role::count());
        $this->assertSame(7, TicketStatus::count());
        $this->assertSame(4, TicketPriority::count());
        $this->assertSame(6, TicketCategory::count());
        $this->assertSame(4, User::count());

        $otherCompany = Company::factory()->create(['name' => 'Other Company']);

        app(CompanyContext::class)->run($otherCompany, function () use ($otherCompany): void {
            $this->assertSame($otherCompany->id, app(CompanyContext::class)->id());
            $this->assertSame(0, TicketStatus::count());
            $this->assertSame(0, TicketPriority::count());
            $this->assertSame(0, TicketCategory::count());
            $this->assertSame(0, User::count());
            $this->assertSame(0, Department::count());
            $this->assertSame(0, Ticket::count());

            $status = TicketStatus::factory()->create([
                'name' => 'New',
                'sort_order' => 1,
            ]);

            $this->assertSame($otherCompany->id, $status->company_id);
        });

        $this->assertSame($defaultCompany->id, app(CompanyContext::class)->id());
        $this->assertSame(7, TicketStatus::count());
        $this->assertSame($defaultCompany->id, TicketStatus::where('name', 'New')->value('company_id'));
    }

    public function test_unique_constraints_are_scoped_per_company(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $otherCompany = Company::factory()->create(['name' => 'Other Company']);

        $this->useCompany($otherCompany);

        TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
        TicketPriority::factory()->create(['name' => 'Normal', 'level' => 2]);
        Asset::factory()->create(['asset_tag' => 'AST-SAME', 'serial_number' => 'SN-SAME']);

        $this->assertQueryException(function (): void {
            TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 2]);
        });

        $this->assertQueryException(function (): void {
            TicketPriority::factory()->create(['name' => 'Normal', 'level' => 3]);
        });

        $this->assertQueryException(function (): void {
            Asset::factory()->create(['asset_tag' => 'AST-SAME']);
        });
    }

    public function test_company_id_is_required_and_cannot_be_changed(): void
    {
        $this->useCompany(Company::factory()->create(['name' => 'First']));
        $department = Department::factory()->create();

        $this->assertSame(app(CompanyContext::class)->id(), $department->company_id);

        $otherCompany = Company::factory()->create(['name' => 'Second']);

        $this->expectException(LogicException::class);
        $department->update(['company_id' => $otherCompany->id]);
    }

    public function test_creating_tenant_models_without_company_context_fails(): void
    {
        $this->clearCompanyContext();

        $this->expectException(LogicException::class);
        Department::create(['name' => 'IT']);
    }

    public function test_services_do_not_cross_company_boundaries(): void
    {
        $this->seed();
        $companyA = $this->useDefaultCompany();
        $service = app(TicketService::class);
        $requesterA = User::where('email', 'user@example.com')->firstOrFail();
        $agentA = User::where('email', 'agent@example.com')->firstOrFail();
        $ticketA = $this->createTicketFor($requesterA, 'Тикет компании A');

        $companyB = Company::factory()->create(['name' => 'Company B']);
        $this->useCompany($companyB);

        $userRole = Role::where('name', Role::USER)->firstOrFail();
        $agentRole = Role::where('name', Role::EMPLOYEE)->firstOrFail();
        $statusB = TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
        $priorityB = TicketPriority::factory()->create(['name' => 'Normal', 'level' => 2]);
        $requesterB = User::factory()->create(['role_id' => $userRole->id]);
        $agentB = User::factory()->create(['role_id' => $agentRole->id]);
        $ticketB = $this->createTicketFor($requesterB, 'Тикет компании B', $priorityB);

        $this->assertSame($companyB->id, $ticketB->company_id);
        $this->assertSame($companyB->id, $ticketB->requester->company_id);

        $this->useCompany($companyA);
        $this->assertSame(0, Ticket::query()->whereKey($ticketB->id)->count());
        $this->assertSame(1, Ticket::query()->count());
        $this->assertTrue(Ticket::query()->firstOrFail()->is($ticketA));
        $this->assertSame(0, User::query()->whereKey($requesterB->id)->count());

        $this->assertThrowsModelNotFound(function () use ($service, $requesterB, $priorityB, $agentA): void {
            $service->create([
                'title' => 'Чужой заявитель',
                'description' => 'Описание',
                'requester_id' => $requesterB->id,
                'priority_id' => $priorityB->id,
            ], $agentA);
        });

        $this->assertThrowsModelNotFound(function () use ($service, $ticketB, $statusB, $agentA): void {
            $service->updateStatus($ticketB, $statusB, $agentA);
        });

        $this->assertThrowsModelNotFound(function () use ($service, $ticketB, $agentA): void {
            $service->addComment($ticketB, $agentA, 'Межкомпанийный комментарий');
        });

        $this->assertThrowsInvalidArgument(function () use ($service, $ticketA, $agentB): void {
            $service->addComment($ticketA, $agentB, 'Межкомпанийный комментарий');
        });

        $this->useCompany($companyB);
        $this->assertSame(0, TicketComment::query()->count());
        $this->assertSame(0, TicketHistory::query()->where('ticket_id', $ticketB->id)->where('user_id', $agentA->id)->count());
    }

    public function test_child_records_inherit_company_from_context_and_ticket(): void
    {
        $this->seed();
        $company = $this->useDefaultCompany();
        $requester = User::where('email', 'user@example.com')->firstOrFail();
        $agent = User::where('email', 'agent@example.com')->firstOrFail();
        $service = app(TicketService::class);
        $ticket = $this->createTicketFor($requester, 'Тикет с дочерними записями');

        $comment = $service->addComment($ticket, $agent, 'Комментарий');
        $attachment = $service->addAttachment($ticket, $agent, [
            'file_name' => 'log.txt',
            'file_path' => 'tickets/log.txt',
            'mime_type' => 'text/plain',
            'file_size' => 1024,
        ], $comment);

        $this->assertSame($company->id, $ticket->company_id);
        $this->assertSame($company->id, $comment->company_id);
        $this->assertSame($company->id, $attachment->company_id);

        $history = TicketHistory::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($company->id, $history->company_id);
        $this->assertTrue($attachment->company->is($company));
        $this->assertSame(1, TicketAttachment::query()->count());
    }

    public function test_http_requests_are_isolated_between_companies(): void
    {
        $this->seed();
        $companyA = $this->useDefaultCompany();

        $requesterA = User::where('email', 'user@example.com')->firstOrFail();
        $agentA = User::where('email', 'agent@example.com')->firstOrFail();
        $ticketA = $this->createTicketFor($requesterA, 'Тикет компании A');

        $companyB = Company::factory()->create(['name' => 'Company B']);

        $this->useCompany($companyB);
        $statusB = TicketStatus::factory()->create(['name' => 'New', 'sort_order' => 1]);
        $inProgressB = TicketStatus::factory()->create(['name' => 'In Progress', 'sort_order' => 2]);
        $priorityB = TicketPriority::factory()->create(['name' => 'B Priority', 'level' => 1]);
        $requesterB = User::factory()->create([
            'role_id' => Role::where('name', Role::USER)->value('id'),
            'name' => 'B Requester',
        ]);
        $agentB = User::factory()->create([
            'role_id' => Role::where('name', Role::EMPLOYEE)->value('id'),
            'name' => 'B Agent',
        ]);
        $ticketB = $this->createTicketFor($requesterB, 'Тикет компании B', $priorityB);
        $this->clearCompanyContext();

        $this->actingAs($agentA)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Тикет компании A')
            ->assertDontSee('Тикет компании B');

        $this->actingAs($agentA)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertDontSee('B Requester')
            ->assertDontSee('B Agent')
            ->assertDontSee('B Priority');

        $this->actingAs($agentA)
            ->get(route('tickets.show', $ticketB))
            ->assertNotFound();

        $this->actingAs($agentA)
            ->patch(route('tickets.status', $ticketB), ['status_id' => $inProgressB->id])
            ->assertNotFound();

        $this->actingAs($agentA)
            ->post(route('tickets.comments', $ticketB), ['body' => 'Межкомпанийный комментарий'])
            ->assertNotFound();

        $this->actingAs($agentA)
            ->post(route('tickets.store'), [
                'title' => 'Заявка с чужим приоритетом',
                'description' => 'Описание',
                'requester_id' => $requesterB->id,
                'priority_id' => $priorityB->id,
            ])
            ->assertSessionHasErrors(['requester_id', 'priority_id']);

        $this->actingAs($agentA)
            ->get(route('tickets.show', $ticketA))
            ->assertOk()
            ->assertSee('Тикет компании A');

        $this->assertSame($statusB->id, $ticketB->refresh()->status_id);
        $this->assertSame(0, TicketComment::query()->count());
        $this->assertSame(1, Ticket::forCompany($companyA)->count());
        $this->assertTrue(Ticket::forCompany($companyA)->firstOrFail()->is($ticketA));
        $this->assertSame($companyB->id, $agentB->company_id);
    }

    private function assertQueryException(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a database query exception.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    private function assertThrowsModelNotFound(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a model not found exception.');
        } catch (ModelNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    private function assertThrowsInvalidArgument(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected an invalid argument exception.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
    }

    private function createTicketFor(User $requester, string $title, ?TicketPriority $priority = null): Ticket
    {
        return app(TicketService::class)->create([
            'title' => $title,
            'description' => 'Описание тестового тикета',
            'requester_id' => $requester->id,
            'priority_id' => ($priority ?? TicketPriority::where('name', 'Normal')->firstOrFail())->id,
        ], $requester);
    }
}
