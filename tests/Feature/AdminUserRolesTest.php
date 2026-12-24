<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_non_app_admin_users_are_forbidden(): void
    {
        $target = User::where('email', 'user@example.com')->firstOrFail();

        foreach (['user@example.com', 'agent@example.com', 'company@example.com'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('admin.users.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.users.update', $target), ['role_id' => Role::where('name', Role::EMPLOYEE)->value('id')])
                ->assertForbidden();
        }
    }

    public function test_app_admin_lists_all_users_including_company_less(): void
    {
        User::factory()->create([
            'company_id' => null,
            'email' => 'newbie@example.com',
        ]);

        $this->actingAs($this->appAdmin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('user@example.com')
            ->assertSee('newbie@example.com')
            ->assertSee('admin@example.com');
    }

    public function test_app_admin_can_change_user_role(): void
    {
        $target = User::where('email', 'user@example.com')->firstOrFail();
        $employeeRole = Role::where('name', Role::EMPLOYEE)->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.update', $target), ['role_id' => $employeeRole->id])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertSame($employeeRole->id, $target->refresh()->role_id);
    }

    public function test_app_admin_can_promote_user_to_company_admin(): void
    {
        $target = User::where('email', 'user@example.com')->firstOrFail();
        $adminRole = Role::where('name', Role::ADMIN)->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.update', $target), ['role_id' => $adminRole->id])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame($adminRole->id, $target->refresh()->role_id);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $target = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.update', $target), ['role_id' => 999])
            ->assertSessionHasErrors('role_id');
    }

    public function test_app_admin_cannot_change_own_role(): void
    {
        $appAdmin = $this->appAdmin();
        $userRole = Role::where('name', Role::USER)->firstOrFail();

        $this->actingAs($appAdmin)
            ->patch(route('admin.users.update', $appAdmin), ['role_id' => $userRole->id])
            ->assertSessionHasErrors('role_id');

        $this->assertSame(Role::APP_ADMIN, $appAdmin->refresh()->role?->name);
    }

    public function test_app_admin_can_assign_company_to_company_less_user(): void
    {
        $company = Company::factory()->create(['name' => 'OtherCo']);
        $target = User::factory()->create([
            'company_id' => null,
            'email' => 'newbie@example.com',
        ]);

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.company', $target), ['company_id' => $company->id])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $target->refresh();

        $this->assertSame($company->id, $target->company_id);
        $this->assertTrue($target->companies()->whereKey($company->id)->exists());
    }

    public function test_app_admin_can_move_user_to_another_company(): void
    {
        $company = Company::factory()->create(['name' => 'OtherCo']);
        $target = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.company', $target), ['company_id' => $company->id])
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();

        $this->assertSame($company->id, $target->company_id);
        $this->assertTrue($target->companies()->whereKey($company->id)->exists());
        $this->assertTrue($target->companies()->whereKey(Company::where('name', 'SMTM')->value('id'))->exists());
    }

    public function test_invalid_company_is_rejected(): void
    {
        $target = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('admin.users.company', $target), ['company_id' => 999])
            ->assertSessionHasErrors('company_id');
    }

    public function test_non_app_admin_cannot_change_user_company(): void
    {
        $company = Company::factory()->create(['name' => 'OtherCo']);
        $target = User::where('email', 'user@example.com')->firstOrFail();
        $agent = User::where('email', 'agent@example.com')->firstOrFail();

        $this->actingAs($agent)
            ->patch(route('admin.users.company', $target), ['company_id' => $company->id])
            ->assertForbidden();
    }

    private function appAdmin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }
}
