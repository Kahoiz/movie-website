<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_guests_cannot_reach_the_logout_route(): void
    {
        // The logout route is auth-only; guests are bounced to login.
        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
