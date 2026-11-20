<?php

namespace App\Http\Services;

use App\Enums\RoleName;
use App\Exceptions\ServiceException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Maximum number of failed login attempts before throttling.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Register a new user with the default roles.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data);

            $user->roles()->attach(
                Role::query()
                    ->whereIn('name', RoleName::defaults())
                    ->pluck('id')
                    ->all(),
            );

            return $user;
        });
    }

    /**
     * Attempt to authenticate the user.
     *
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws ServiceException
     * @throws ValidationException
     */
    public function login(array $credentials, bool $remember = false, ?string $ip = null): User
    {
        $throttleKey = $this->throttleKey($credentials['email'], $ip);

        $this->ensureIsNotRateLimited($throttleKey);

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey);

            throw ServiceException::make(
                message: 'Wrong Password',
                statusCode: 422,
            );
        }

        Auth::guard('web')->login($user, $remember);

        RateLimiter::clear($throttleKey);

        return $user;
    }

    /**
     * Log the authenticated user out.
     */
    public function logout(): void
    {
        Auth::guard('web')->logout();
    }

    /**
     * Build the rate limiter key for the given credentials.
     */
    private function throttleKey(string $email, ?string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ]),
        ])->status(429);
    }
}
