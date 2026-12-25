<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_user_can_view_own_profile(): void
    {
        $this->actingAs($this->user())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('user@example.com')
            ->assertSee('Смена пароля');
    }

    public function test_user_can_update_name_phone_and_department(): void
    {
        $company = $this->useDefaultCompany();
        $department = Department::factory()->create(['name' => 'Техподдержка']);

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Новое Имя',
                'phone' => '+7 900 123-45-67',
                'department_id' => $department->id,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $user = $this->user()->refresh();

        $this->assertSame('Новое Имя', $user->name);
        $this->assertSame('+7 900 123-45-67', $user->phone);
        $this->assertSame($department->id, $user->department_id);
    }

    public function test_user_can_clear_department(): void
    {
        $this->useDefaultCompany();
        $department = Department::factory()->create();

        $user = $this->user();
        $user->update(['department_id' => $department->id]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'department_id' => '',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->refresh()->department_id);
    }

    public function test_user_cannot_select_department_of_other_company(): void
    {
        $this->useDefaultCompany();
        $otherCompany = Company::factory()->create(['name' => 'OtherCo']);

        $foreignDepartment = app(CompanyContext::class)->run($otherCompany, fn (): Department => Department::factory()->create());

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Новое Имя',
                'department_id' => $foreignDepartment->id,
            ])
            ->assertSessionHasErrors('department_id');

        $this->assertSame('Demo User', $this->user()->refresh()->name);
    }

    public function test_user_cannot_select_inactive_department(): void
    {
        $this->useDefaultCompany();
        $department = Department::factory()->inactive()->create();

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Новое Имя',
                'department_id' => $department->id,
            ])
            ->assertSessionHasErrors('department_id');
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->useDefaultCompany();

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Demo User',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Demo User',
                'current_password' => 'wrong-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $this->useDefaultCompany();

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Demo User',
                'current_password' => 'password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password-1', $this->user()->refresh()->password_hash));
    }

    public function test_new_password_must_match_confirmation(): void
    {
        $this->useDefaultCompany();

        $this->actingAs($this->user())
            ->patch(route('profile.update'), [
                'name' => 'Demo User',
                'current_password' => 'password',
                'password' => 'new-password-1',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_app_admin_without_company_can_view_and_update_profile(): void
    {
        $admin = User::factory()->create([
            'email' => 'root@example.com',
            'password_hash' => Hash::make('password'),
            'role_id' => Role::where('name', Role::APP_ADMIN)->value('id'),
            'company_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Отдел');

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => 'Корневой администратор',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('Корневой администратор', $admin->refresh()->name);
    }

    public function test_app_admin_without_company_cannot_set_department(): void
    {
        $this->useDefaultCompany();
        $department = Department::factory()->create();
        $this->clearCompanyContext();

        $admin = User::factory()->create([
            'email' => 'root@example.com',
            'password_hash' => Hash::make('password'),
            'role_id' => Role::where('name', Role::APP_ADMIN)->value('id'),
            'company_id' => null,
            'is_active' => true,
        ]);

        $this->assertNull($admin->company_id);

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => 'Корневой администратор',
                'department_id' => $department->id,
            ])
            ->assertSessionHasErrors('department_id');

        $this->assertNull($admin->refresh()->department_id);
    }

    private function user(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }
}
