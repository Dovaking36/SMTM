<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyDepartmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_company_admin_can_view_departments_page(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->get(route('companies.departments', $company))
            ->assertOk()
            ->assertSee('Добавить отдел');
    }

    public function test_company_admin_can_add_department(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.departments.store', $company), [
                'name' => 'ИТ-отдел',
                'description' => 'Поддержка рабочих мест',
            ])
            ->assertRedirect(route('companies.departments', $company))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('departments', [
            'company_id' => $company->id,
            'name' => 'ИТ-отдел',
            'is_active' => true,
        ]);
    }

    public function test_department_name_must_be_unique_within_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        app(CompanyContext::class)->run($company, function (): void {
            Department::factory()->create(['name' => 'ИТ-отдел']);
        });

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.departments.store', $company), ['name' => 'ИТ-отдел'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Department::where('name', 'ИТ-отдел')->count());
    }

    public function test_company_admin_can_deactivate_and_reactivate_department(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $department = app(CompanyContext::class)->run($company, fn (): Department => Department::factory()->create(['name' => 'Склад']));

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.departments.update', [$company, $department]), ['is_active' => '0'])
            ->assertRedirect(route('companies.departments', $company));

        $this->assertFalse($department->refresh()->is_active);

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.departments.update', [$company, $department]), ['is_active' => '1'])
            ->assertRedirect(route('companies.departments', $company));

        $this->assertTrue($department->refresh()->is_active);
    }

    public function test_employee_cannot_manage_departments(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $employee = User::where('email', 'agent@example.com')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('companies.departments', $company))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('companies.departments.store', $company), ['name' => 'ИТ-отдел'])
            ->assertForbidden();

        $this->assertSame(0, Department::where('name', 'ИТ-отдел')->count());
    }

    public function test_company_admin_cannot_manage_other_company_departments(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'Beta']);

        $this->actingAs($this->companyAdmin())
            ->get(route('companies.departments', $otherCompany))
            ->assertForbidden();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.departments.store', $otherCompany), ['name' => 'ИТ-отдел'])
            ->assertForbidden();

        $this->assertSame(0, Department::where('name', 'ИТ-отдел')->count());
    }

    public function test_app_admin_can_add_department_to_any_company(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'Beta']);

        $this->actingAs($this->appAdmin())
            ->post(route('companies.departments.store', $otherCompany), ['name' => 'ИТ-отдел'])
            ->assertRedirect(route('companies.departments', $otherCompany));

        $this->assertDatabaseHas('departments', [
            'company_id' => $otherCompany->id,
            'name' => 'ИТ-отдел',
        ]);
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
