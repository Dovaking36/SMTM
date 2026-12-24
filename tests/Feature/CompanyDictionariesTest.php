<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyDictionariesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_company_admin_can_view_dictionary_pages(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        foreach (['companies.statuses', 'companies.priorities', 'companies.categories'] as $routeName) {
            $this->actingAs($this->companyAdmin())
                ->get(route($routeName, $company))
                ->assertOk()
                ->assertSee('Добавить');
        }
    }

    public function test_company_admin_can_add_status(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.statuses.store', $company), [
                'name' => 'Ожидает подтверждения',
                'sort_order' => 8,
                'is_closed' => '1',
            ])
            ->assertRedirect(route('companies.statuses', $company))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('ticket_statuses', [
            'company_id' => $company->id,
            'name' => 'Ожидает подтверждения',
            'is_closed' => true,
        ]);
    }

    public function test_status_name_must_be_unique_within_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.statuses.store', $company), [
                'name' => 'New',
                'sort_order' => 8,
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame(7, TicketStatus::where('company_id', $company->id)->count());
    }

    public function test_company_admin_can_toggle_status_active(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $status = TicketStatus::where('name', 'New')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.statuses.update', [$company, $status]), ['is_active' => '0'])
            ->assertRedirect(route('companies.statuses', $company));

        $this->assertFalse($status->refresh()->is_active);
    }

    public function test_company_admin_can_add_priority(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.priorities.store', $company), [
                'name' => 'Срочный',
                'level' => 5,
            ])
            ->assertRedirect(route('companies.priorities', $company));

        $this->assertDatabaseHas('ticket_priorities', [
            'company_id' => $company->id,
            'name' => 'Срочный',
            'level' => 5,
        ]);
    }

    public function test_priority_level_must_be_unique_within_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.priorities.store', $company), [
                'name' => 'Срочный',
                'level' => 2,
            ])
            ->assertSessionHasErrors('level');
    }

    public function test_company_admin_can_add_category_with_parent(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $parent = TicketCategory::where('name', 'Hardware')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.categories.store', $company), [
                'name' => 'Мониторы',
                'parent_id' => $parent->id,
                'description' => 'Проблемы с дисплеями',
            ])
            ->assertRedirect(route('companies.categories', $company));

        $category = TicketCategory::where('name', 'Мониторы')->firstOrFail();

        $this->assertSame($parent->id, $category->parent_id);
        $this->assertSame($company->id, $category->company_id);
    }

    public function test_employee_cannot_manage_dictionaries(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $employee = User::where('email', 'agent@example.com')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('companies.statuses', $company))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('companies.statuses.store', $company), [
                'name' => 'Новый',
                'sort_order' => 9,
            ])
            ->assertForbidden();
    }

    public function test_company_admin_cannot_manage_other_company_dictionaries(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'Beta']);

        $this->actingAs($this->companyAdmin())
            ->get(route('companies.statuses', $otherCompany))
            ->assertForbidden();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.priorities.store', $otherCompany), [
                'name' => 'Срочный',
                'level' => 9,
            ])
            ->assertForbidden();

        $this->assertSame(0, TicketPriority::where('company_id', $otherCompany->id)->where('name', 'Срочный')->count());
    }

    public function test_app_admin_can_add_status_to_any_company(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'Beta']);

        $this->actingAs($this->appAdmin())
            ->post(route('companies.statuses.store', $otherCompany), [
                'name' => 'Эскалация',
                'sort_order' => 8,
            ])
            ->assertRedirect(route('companies.statuses', $otherCompany));

        $this->assertDatabaseHas('ticket_statuses', [
            'company_id' => $otherCompany->id,
            'name' => 'Эскалация',
        ]);
    }

    public function test_dictionaries_of_different_companies_are_independent(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'Beta']);

        app(CompanyContext::class)->run($otherCompany, function (): void {
            TicketStatus::query()->create(['name' => 'Beta Status', 'sort_order' => 1]);
        });

        $this->actingAs($this->appAdmin())
            ->get(route('companies.statuses', $company))
            ->assertOk()
            ->assertDontSee('Beta Status');
    }

    private function appAdmin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function companyAdmin(): User
    {
        return User::where('email', 'company@example.com')->firstOrFail();
    }
}
