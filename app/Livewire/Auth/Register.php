<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Minimal registration: name, email, password. Creates the account, logs the user straight in.
 *
 * The password is stored plain here and hashed by the User model's 'hashed' cast (so it is never
 * persisted in the clear); no email verification is required — see REQUIREMENTS.
 *
 * Sign-ups are rate-limited per IP so the endpoint can't be used to mass-create accounts.
 */
#[Layout('components.layouts.app')]
#[Title('Create account — CouchPotato')]
class Register extends Component
{
    /** How many accounts one IP may create per minute. */
    private const MAX_SIGNUPS_PER_MINUTE = 5;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // At least 8 characters with mixed case and a number.
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ];
    }

    public function register()
    {
        $this->ensureIsNotRateLimited();

        $validated = $this->validate();

        RateLimiter::hit($this->throttleKey());

        $user = User::create($validated);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect('/', navigate: true);
    }

    /**
     * Block further sign-ups from this IP once it has created too many accounts this minute.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_SIGNUPS_PER_MINUTE)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Rate-limiter bucket: registrations from this IP.
     */
    protected function throttleKey(): string
    {
        return 'register|'.request()->ip();
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
