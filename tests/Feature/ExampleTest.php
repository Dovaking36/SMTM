<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/tickets')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_the_tickets_page(): void
    {
        $this->seed();

        $user = User::where('email', 'user@example.com')->firstOrFail();

        $this->actingAs($user)
            ->get('/tickets')
            ->assertOk()
            ->assertSee('Заявки');
    }
}
