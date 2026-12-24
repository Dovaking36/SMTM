<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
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

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'target@example.com',
            ])
            ->assertRedirect(route('companies.users', $company))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->id,
            'user_id' => $target->id,
        ]);

        $target->refresh();

        $this->assertSame($company->id, $target->company_id);
        $this->assertTrue($target->companies()->whereKey($otherCompany->id)->exists());
        $this->assertTrue($target->companies()->whereKey($company->id)->exists());
    }

    public function test_unknown_email_is_rejected(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'nobody@example.com',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_duplicate_membership_is_rejected(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->companyAdmin())
            ->post(route('companies.users.store', $company), [
                'email' => 'user@example.com',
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
            ->post(route('companies.users.store', $company), ['email' => 'user@example.com'])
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

    private function companyAdmin(): User
    {
        return User::where('email', 'company@example.com')->firstOrFail();
    }
}
