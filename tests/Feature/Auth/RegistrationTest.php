<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_new_users_can_register_and_are_logged_in(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Ada Lovelace')
            ->set('email', 'ada@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'Password123')
            ->call('register')
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com', 'name' => 'Ada Lovelace']);
    }

    public function test_the_password_is_hashed_not_stored_in_plain_text(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Ada')
            ->set('email', 'ada@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'Password123')
            ->call('register');

        $user = User::firstWhere('email', 'ada@example.com');

        $this->assertNotSame('Password123', $user->password);
        $this->assertTrue(password_get_info($user->password)['algo'] !== null);
    }

    public function test_registration_requires_a_matching_password_confirmation(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Ada')
            ->set('email', 'ada@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'different')
            ->call('register')
            ->assertHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(Register::class)
            ->set('name', 'Ada')
            ->set('email', 'taken@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'Password123')
            ->call('register')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_registration_rejects_a_weak_password(): void
    {
        // No uppercase and no number → fails the mixed-case + numbers policy.
        Livewire::test(Register::class)
            ->set('name', 'Ada')
            ->set('email', 'ada@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasErrors(['password']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
    }

    public function test_registration_is_rate_limited_per_ip(): void
    {
        // Exhaust the per-IP sign-up allowance (the component keys on the test client IP).
        foreach (range(1, 5) as $ignored) {
            RateLimiter::hit('register|127.0.0.1');
        }

        Livewire::test(Register::class)
            ->set('name', 'Ada')
            ->set('email', 'ada@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'Password123')
            ->call('register')
            ->assertHasErrors('email')
            ->assertSee('Too many');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
    }
}
