<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationAndCompaniesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->clearCompanyContext();
    }

    public function test_guest_can_register_without_company(): void
    {
        $this->get('/register')->assertOk()->assertSee('Регистрация');

        $this->post('/register', [
            'name' => 'Иван Петров',
            'email' => 'ivan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('companies.create'));

        $user = User::query()->where('email', 'ivan@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->company_id);
        $this->assertSame(Role::USER, $user->role?->name);
        $this->assertFalse($user->isPlatformAdmin());
        $this->assertTrue(Hash::check('password123', $user->password_hash));

        $this->get(route('companies.create'))->assertOk()->assertSee('Создать компанию');
    }

    public function test_registration_rejects_duplicate_email_and_mismatched_password(): void
    {
        $this->post('/register', [
            'name' => 'Другой Иван',
            'email' => 'user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->post('/register', [
            'name' => 'Иван',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'wrong-password',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_user_without_company_is_redirected_away_from_tenant_routes(): void
    {
        $user = $this->registerUser('noc@example.com');

        $this->actingAs($user)
            ->get(route('tickets.index'))
            ->assertRedirect(route('companies.create'));

        $this->actingAs($user)
            ->get(route('company.show'))
            ->assertRedirect(route('companies.create'));

        $this->assertNull($user->fresh()->company_id);
    }

    public function test_user_creates_company_and_becomes_its_owner_and_admin(): void
    {
        $owner = $this->registerUser('owner@example.com');

        $this->post(route('companies.store'), ['name' => 'Acme'])
            ->assertRedirect(route('company.show'));

        $company = Company::query()->where('name', 'Acme')->firstOrFail();
        $owner->refresh();

        $this->assertSame($owner->id, $company->owner_id);
        $this->assertSame($company->id, $owner->company_id);
        $this->assertSame(Role::ADMIN, $owner->role?->name);

        $this->assertSame(7, $company->ticketStatuses()->count());
        $this->assertSame(4, $company->ticketPriorities()->count());
        $this->assertSame(6, $company->ticketCategories()->count());

        $this->actingAs($owner)
            ->get(route('company.show'))
            ->assertOk()
            ->assertSee('Acme')
            ->assertSee('owner@example.com');
    }

    public function test_company_name_is_unique_and_user_cannot_create_second_company(): void
    {
        $owner = $this->registerUser('owner2@example.com');
        $this->post(route('companies.store'), ['name' => 'Unique Co'])->assertRedirect();
        $owner->refresh();

        $this->actingAs($owner)
            ->post(route('companies.store'), ['name' => 'Another Co'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('companies.create'))
            ->assertRedirect(route('company.show'));

        $this->post('/logout');

        $other = $this->registerUser('other@example.com');
        $this->actingAs($other)
            ->post(route('companies.store'), ['name' => 'Unique Co'])
            ->assertSessionHasErrors('name');
    }

    public function test_company_owner_can_add_clients_and_agents(): void
    {
        $owner = $this->registerUser('head@example.com');
        $this->post(route('companies.store'), ['name' => 'Beta'])->assertRedirect();
        $owner->refresh();
        $company = Company::query()->where('name', 'Beta')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('company.users.create'))
            ->assertOk()
            ->assertSee('Клиент')
            ->assertSee('агент');

        $this->actingAs($owner)
            ->post(route('company.users.store'), [
                'name' => 'Клиент Бета',
                'email' => 'client@beta.test',
                'role' => Role::USER,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('company.show'));

        $this->actingAs($owner)
            ->post(route('company.users.store'), [
                'name' => 'Агент Бета',
                'email' => 'agent@beta.test',
                'role' => Role::AGENT,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('company.show'));

        $client = User::query()->where('email', 'client@beta.test')->firstOrFail();
        $agent = User::query()->where('email', 'agent@beta.test')->firstOrFail();

        $this->assertSame($company->id, $client->company_id);
        $this->assertSame($company->id, $agent->company_id);
        $this->assertSame(Role::USER, $client->role?->name);
        $this->assertSame(Role::AGENT, $agent->role?->name);
        $this->assertTrue(Hash::check('password123', $agent->password_hash));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'agent@beta.test',
            'password' => 'password123',
        ])->assertRedirect(route('tickets.index'));

        $this->assertAuthenticatedAs($agent);
        $this->get(route('tickets.index'))->assertOk()->assertSee('Beta');
    }

    public function test_regular_member_cannot_manage_company_or_add_users(): void
    {
        $this->useDefaultCompany();
        $company = $this->defaultCompany();
        $agent = User::query()->where('email', 'agent@example.com')->firstOrFail();
        $this->clearCompanyContext();

        $this->actingAs($agent)
            ->get(route('company.show'))
            ->assertForbidden();

        $this->actingAs($agent)
            ->post(route('company.users.store'), [
                'name' => 'Новый',
                'email' => 'new@smtm.test',
                'role' => Role::AGENT,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertForbidden();

        $this->assertSame(0, User::query()->where('email', 'new@smtm.test')->count());
        $this->assertNull($company->owner_id);
    }

    private function registerUser(string $email): User
    {
        $this->post('/register', [
            'name' => 'Пользователь',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('companies.create'));

        return User::query()->where('email', $email)->firstOrFail();
    }
}
