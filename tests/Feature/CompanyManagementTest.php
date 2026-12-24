<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/companies')->assertRedirect(route('login'));
        $this->post('/companies', ['name' => 'Alpha'])->assertRedirect(route('login'));
    }

    public function test_only_app_admin_can_manage_companies(): void
    {
        foreach (['user@example.com', 'agent@example.com', 'company@example.com'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)->get('/companies')->assertForbidden();
            $this->actingAs($user)->post('/companies', ['name' => 'Alpha'])->assertForbidden();
        }
    }

    public function test_app_admin_can_list_companies(): void
    {
        $this->actingAs($this->appAdmin())
            ->get(route('companies.index'))
            ->assertOk()
            ->assertSee('SMTM');
    }

    public function test_app_admin_can_create_company_with_default_dictionaries(): void
    {
        $this->actingAs($this->appAdmin())
            ->post(route('companies.store'), ['name' => 'Alpha'])
            ->assertRedirect(route('companies.index'));

        $company = Company::where('name', 'Alpha')->firstOrFail();

        app(CompanyContext::class)->run($company, function (): void {
            $this->assertSame(7, TicketStatus::count());
            $this->assertSame(4, TicketPriority::count());
        });
    }

    public function test_company_name_must_be_unique(): void
    {
        Company::factory()->create(['name' => 'Alpha']);

        $this->actingAs($this->appAdmin())
            ->post(route('companies.store'), ['name' => 'Alpha'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Company::where('name', 'Alpha')->count());
    }

    public function test_app_admin_can_rename_and_deactivate_another_company(): void
    {
        $company = Company::factory()->create(['name' => 'Beta']);

        $this->actingAs($this->appAdmin())
            ->patch(route('companies.update', $company), [
                'name' => 'Beta Renamed',
                'is_active' => '0',
            ])
            ->assertRedirect(route('companies.index'));

        $company->refresh();

        $this->assertSame('Beta Renamed', $company->name);
        $this->assertFalse($company->is_active);
    }

    public function test_app_admin_cannot_deactivate_own_company(): void
    {
        $company = Company::where('name', 'SMTM')->firstOrFail();

        $this->actingAs($this->appAdmin())
            ->patch(route('companies.update', $company), [
                'name' => 'SMTM',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($company->refresh()->is_active);
    }

    private function appAdmin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }
}
