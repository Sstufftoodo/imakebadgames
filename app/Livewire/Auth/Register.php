<?php

namespace App\Livewire\Auth;

use App\Events\Frontend\UserRegistered;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use NjoguAmos\Turnstile\Turnstile;
use Illuminate\Validation\ValidationException;

#[Title('Register')]
#[Layout('components.layouts.auth')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    // Turnstile token from the client
    public string $cf_turnstile_response = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Validate turnstile token if enabled
        if (config('turnstile.enabled')) {
            $token = $this->cf_turnstile_response ?: request()->input(config('turnstile.field'));
            if (! (new Turnstile())->validate(token: $token)) {
                throw ValidationException::withMessages([
                    config('turnstile.field') => trans('turnstile::turnstile.failed'),
                ]);
            }
        }

        $validated['password'] = $validated['password'];

        $user = User::create($validated);

        $username = intval(config('app.initial_username')) + $user->id;
        $user->username = strval($username);
        $user->last_ip = optional(request())->getClientIp();
        $user->save();

        // event(new Registered($user));
        event(new UserRegistered($user));

        Auth::login($user);

        $this->redirect(route('home', absolute: false), navigate: true);
    }
}
