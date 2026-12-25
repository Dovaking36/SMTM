<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Регистрация')
            ->assertSee('data-toggle-password');
    }

    public function test_guest_can_register_with_email_and_password(): void
    {
        $this->post('/register', [
            'email' => 'newbie@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('account.no-company'));

        $this->assertAuthenticated();

        $user = User::where('email', 'newbie@example.com')->firstOrFail();

        $this->assertSame('user', $user->role?->name);
        $this->assertNull($user->company_id);
        $this->assertSame(0, $user->companies()->count());
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->post('/register', [
            'email' => 'user@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_confirmation_is_required(): void
    {
        $this->post('/register', [
            'email' => 'newbie@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_short_password_is_rejected(): void
    {
        $this->post('/register', [
            'email' => 'newbie@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_company_less_user_is_redirected_to_account_page(): void
    {
        $user = User::factory()->create([
            'company_id' => null,
            'email' => 'newbie@example.com',
        ]);

        $this->actingAs($user)
            ->get('/tickets')
            ->assertRedirect(route('account.no-company'));

        $this->actingAs($user)
            ->get(route('account.no-company'))
            ->assertOk()
            ->assertSee('Вы ещё не добавлены ни в одну компанию');
    }

    public function test_company_less_user_can_login(): void
    {
        User::factory()->create([
            'company_id' => null,
            'email' => 'newbie@example.com',
        ]);

        $this->post('/login', [
            'email' => 'newbie@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.no-company'));

        $this->assertAuthenticated();
    }

    public function test_user_gains_access_after_admin_adds_them_to_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();
        $admin = User::where('email', 'company@example.com')->firstOrFail();
        $userRole = Role::where('name', Role::USER)->firstOrFail();

        User::factory()->create([
            'company_id' => null,
            'email' => 'newbie@example.com',
        ]);

        $this->actingAs($admin)
            ->post(route('companies.users.store', $company), [
                'email' => 'newbie@example.com',
                'role_id' => $userRole->id,
            ])
            ->assertRedirect(route('companies.users', $company));

        $user = User::where('email', 'newbie@example.com')->firstOrFail();

        $this->assertSame($company->id, $user->company_id);
        $this->assertSame($userRole->id, $user->role_id);

        $this->actingAs($user)
            ->get('/tickets')
            ->assertOk();
    }

    public function test_example_com_user_is_auto_verified_on_registration(): void
    {
        $this->post('/register', [
            'email' => 'demo@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('account.no-company'));

        $user = User::where('email', 'demo@example.com')->firstOrFail();

        $this->assertNotNull($user->email_verified_at);
    }

    public function test_non_example_com_user_must_verify_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'email' => 'person@gmail.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'person@gmail.com')->firstOrFail();

        $this->assertNull($user->email_verified_at);
        $this->actingAs($user)->get(route('account.no-company'))->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
