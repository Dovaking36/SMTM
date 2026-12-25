<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_company_admin_can_view_company_users(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->get(route('companies.users', $company))
            ->assertOk()
            ->assertSee('Demo User')
            ->assertSee('Demo Employee')
            ->assertSee('Demo App Admin');
    }

    public function test_company_admin_can_add_existing_user_by_email(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);
        $target = User::factory()->create([
            'email' => 'target@example.com',
            'company_id' => $otherCompany->id,
        ]);
        $employeeRole = Role::where('name', Role::EMPLOYEE)->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'target@example.com',
                'role_id' => $employeeRole->id,
            ])
            ->assertRedirect(route('companies.users', $company))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $target->id,
        ]);

        $target->refresh();

        $this->assertSame($company->id, $target->company_id);
        $this->assertSame($employeeRole->id, $target->role_id);
        $this->assertTrue($target->companies()->whereKey($otherCompany->id)->exists());
        $this->assertTrue($target->companies()->whereKey($company->id)->exists());
    }

    public function test_unknown_email_is_rejected(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $userRole = Role::where('name', Role::USER)->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'nobody@example.com',
                'role_id' => $userRole->id,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_duplicate_membership_is_rejected(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $userRole = Role::where('name', Role::USER)->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'user@example.com',
                'role_id' => $userRole->id,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_employee_cannot_manage_company_users(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $employee = User::where('email', 'agent@example.com')->firstOrFail();

        $this->actingAs($employee)
            ->get(route('companies.users', $company))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('companies.users.store', $company), [
                'email' => 'user@example.com',
                'role_id' => Role::where('name', Role::USER)->value('id'),
            ])
            ->assertForbidden();
    }

    public function test_company_admin_cannot_manage_other_company(): void
    {
        $smtm = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);
        $otherAdmin = User::factory()->create([
            'company_id' => $otherCompany->id,
            'role_id' => Role::where('name', Role::ADMIN)->value('id'),
        ]);

        $this->actingAs($otherAdmin)
            ->get(route('companies.users', $smtm))
            ->assertForbidden();
    }

    public function test_user_can_switch_between_companies(): void
    {
        $smtm = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);
        $user = User::factory()->create([
            'company_id' => $otherCompany->id,
        ]);

        $user->companies()->attach($smtm->id);

        $this->actingAs($user)
            ->post(route('company.switch'), ['company_id' => $smtm->id])
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('status');

        $this->assertSame($smtm->id, $user->refresh()->company_id);
    }

    public function test_user_cannot_switch_to_company_without_membership(): void
    {
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user)
            ->post(route('company.switch'), ['company_id' => $otherCompany->id])
            ->assertSessionHasErrors('company_id');

        $this->assertSame(
            Company::where('name', 'SMTM')->value('id'),
            $user->refresh()->company_id,
        );
    }

    public function test_company_admin_can_change_member_role(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $member = User::where('email', 'user@example.com')->firstOrFail();
        $employeeRole = Role::where('name', Role::EMPLOYEE)->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.users.update', [$company, $member->id]), [
                'role_id' => $employeeRole->id,
            ])
            ->assertRedirect(route('companies.users', $company))
            ->assertSessionHas('status');

        $this->assertSame($employeeRole->id, $member->refresh()->role_id);
    }

    public function test_company_admin_cannot_change_own_role_or_app_admin_role(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $companyAdmin = $this->companyAdmin();
        $appAdmin = User::where('email', 'admin@example.com')->firstOrFail();
        $userRole = Role::where('name', Role::USER)->firstOrFail();

        $this->actingAs($companyAdmin)
            ->patch(route('companies.users.update', [$company, $companyAdmin->id]), [
                'role_id' => $userRole->id,
            ])
            ->assertSessionHasErrors('role_id');

        $this->actingAs($companyAdmin)
            ->patch(route('companies.users.update', [$company, $appAdmin->id]), [
                'role_id' => $userRole->id,
            ])
            ->assertForbidden();

        $this->assertSame(Role::APP_ADMIN, $appAdmin->refresh()->role?->name);
    }

    public function test_company_admin_can_deactivate_and_reactivate_member(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $member = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.users.active', [$company, $member->id]), ['is_active' => '0'])
            ->assertRedirect(route('companies.users', $company));

        $this->assertFalse($member->refresh()->is_active);

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.users.active', [$company, $member->id]), ['is_active' => '1'])
            ->assertRedirect(route('companies.users', $company));

        $this->assertTrue($member->refresh()->is_active);
    }

    public function test_company_admin_cannot_deactivate_or_remove_self(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $companyAdmin = $this->companyAdmin();

        $this->actingAs($companyAdmin)
            ->patch(route('companies.users.active', [$company, $companyAdmin->id]), ['is_active' => '0'])
            ->assertSessionHasErrors('is_active');

        $this->actingAs($companyAdmin)
            ->delete(route('companies.users.destroy', [$company, $companyAdmin->id]))
            ->assertSessionHasErrors('user');

        $this->assertTrue($companyAdmin->refresh()->is_active);
        $this->assertTrue($companyAdmin->companies()->whereKey($company->id)->exists());
    }

    public function test_company_admin_cannot_deactivate_or_remove_app_admin(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $appAdmin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.users.active', [$company, $appAdmin->id]), ['is_active' => '0'])
            ->assertForbidden();

        $this->actingAs($this->companyAdmin())
            ->delete(route('companies.users.destroy', [$company, $appAdmin->id]))
            ->assertForbidden();

        $this->assertTrue($appAdmin->refresh()->is_active);
        $this->assertTrue($appAdmin->companies()->whereKey($company->id)->exists());
    }

    public function test_company_admin_can_remove_member_from_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $member = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->delete(route('companies.users.destroy', [$company, $member->id]))
            ->assertRedirect(route('companies.users', $company))
            ->assertSessionHas('status');

        $member->refresh();

        $this->assertFalse($member->companies()->whereKey($company->id)->exists());
        $this->assertNull($member->company_id);
    }

    public function test_removed_member_keeps_their_other_company(): void
    {
        $smtm = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);

        $member = User::factory()->create([
            'email' => 'nomad@example.com',
            'company_id' => $smtm->id,
        ]);
        $member->companies()->attach($otherCompany->id);

        $this->actingAs($this->companyAdmin())
            ->delete(route('companies.users.destroy', [$smtm, $member->id]))
            ->assertRedirect(route('companies.users', $smtm));

        $member->refresh();

        $this->assertFalse($member->companies()->whereKey($smtm->id)->exists());
        $this->assertSame($otherCompany->id, $member->company_id);
    }

    public function test_non_member_cannot_be_removed_or_edited(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);

        $stranger = app(CompanyContext::class)->run($otherCompany, fn (): User => User::factory()->create(['email' => 'stranger@example.com']));

        $this->actingAs($this->companyAdmin())
            ->delete(route('companies.users.destroy', [$company, $stranger->id]))
            ->assertNotFound();

        $this->actingAs($this->companyAdmin())
            ->patch(route('companies.users.active', [$company, $stranger->id]), ['is_active' => '0'])
            ->assertNotFound();
    }

    public function test_employee_cannot_remove_members(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $employee = User::where('email', 'agent@example.com')->firstOrFail();
        $member = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($employee)
            ->delete(route('companies.users.destroy', [$company, $member->id]))
            ->assertForbidden();

        $this->assertTrue($member->refresh()->companies()->whereKey($company->id)->exists());
    }

    private function companyAdmin(): User
    {
        return User::where('email', 'company@example.com')->firstOrFail();
    }
}
