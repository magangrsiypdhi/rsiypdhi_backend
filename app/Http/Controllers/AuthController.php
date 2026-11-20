<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Http\Responses\SuccessResponse;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user and start an authenticated session.
     */
    public function register(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create($validated);

            $user->roles()->attach(
                Role::query()
                    ->whereIn('name', RoleName::defaults())
                    ->pluck('id')
                    ->all(),
            );

            return $user;
        });

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user->load('roles'),
            message: 'Registration successful.',
            statusCode: 201,
        );
    }

    /**
     * Authenticate the user and start a session.
     */
    public function login(Request $request): SuccessResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(
            Str::lower($credentials['email']).'|'.$request->ip(),
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ])->status(429);
        }

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $request->user()->load('roles'),
            message: 'Logged in successfully.',
        );
    }

    /**
     * Log the user out and invalidate the session.
     */
    public function logout(Request $request): SuccessResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return SuccessResponse::make(message: 'Logged out successfully.');
    }
}
