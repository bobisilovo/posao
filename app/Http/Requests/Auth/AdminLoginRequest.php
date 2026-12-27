<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AdminLoginRequest extends LoginRequest
{
    /**
     * Attempt to authenticate an account that may access the admin panel.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');
        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (
            ! $user instanceof User
            || ! $user->isActive()
            || ! $provider->validateCredentials($user, $credentials)
            || ! $user->canAccessPanel(Filament::getPanel('admin'))
        ) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('messages.auth.admin_failed'),
            ]);
        }

        Auth::guard('web')->login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }
}
