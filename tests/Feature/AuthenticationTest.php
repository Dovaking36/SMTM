<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_is_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/tickets')->assertRedirect(route('login'));
        $this->get('/tickets/create')->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Вход')
            ->assertSee('Email');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertRedirect(route('tickets.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->last_login_at);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_login_with_remember_me(): void
    {
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('tickets.index'));
        $response->assertCookie(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->remember_token);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $role = Role::where('name', Role::USER)->firstOrFail();

        User::factory()->inactive()->create([
            'role_id' => $role->id,
            'email' => 'inactive@example.com',
            'password_hash' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_from_inactive_company_cannot_login(): void
    {
        $company = Company::factory()->inactive()->create();
        $role = Role::where('name', Role::USER)->firstOrFail();

        $this->useCompany($company);

        User::factory()->create([
            'role_id' => $role->id,
            'email' => 'blocked@example.com',
            'password_hash' => 'password',
        ]);

        $this->clearCompanyContext();

        $this->post('/login', [
            'email' => 'blocked@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('tickets.index'));
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $key = 'user@example.com|127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'user@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        RateLimiter::clear($key);
    }

    public function test_inactive_user_session_is_terminated(): void
    {
        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/tickets')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
