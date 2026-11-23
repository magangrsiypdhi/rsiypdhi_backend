<?php

namespace App\Http\Services;

use App\Enums\RoleName;
use App\Exceptions\ServiceException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Maximum number of failed login attempts before the account is locked.
     */
    private const MAX_ATTEMPTS = 3;

    /**
     * Register a new user with the default roles.
     *
     * @param  array{username: string, password: string}  $data
     */
    public function register(array $data, ?string $ip = null, ?string $userAgent = null): User
    {
        return DB::transaction(function () use ($data, $ip, $userAgent): User {
            $user = User::create($data);

            $user->roles()->attach(
                Role::query()
                    ->whereIn('name', RoleName::defaults())
                    ->pluck('id')
                    ->all(),
            );

            $this->recordLogin($user, $ip, $userAgent);

            return $user;
        });
    }

    /**
     * Attempt to authenticate the user.
     *
     * The account is locked once the user reaches the maximum number of
     * failed login attempts.
     *
     * @param  array{username: string, password: string}  $credentials
     *
     * @throws ServiceException
     */
    public function login(array $credentials, bool $remember = false, ?string $ip = null, ?string $userAgent = null): User
    {
        $user = User::query()
            ->where('username', $credentials['username'])
            ->first();

        if ($user?->is_lock) {
            throw $this->lockedException();
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $user->increment('failed_login_attempts');

                if ($user->failed_login_attempts >= self::MAX_ATTEMPTS) {
                    $user->is_lock = true;
                    $user->save();

                    throw $this->lockedException();
                }
            }

            throw ServiceException::make(
                message: 'Username atau password salah.',
                statusCode: 422,
            );
        }

        if ($user->failed_login_attempts > 0) {
            $user->failed_login_attempts = 0;
            $user->save();
        }

        Auth::guard('web')->login($user, $remember);

        $this->recordLogin($user, $ip, $userAgent);

        return $user;
    }

    /**
     * Record a successful login for the user.
     */
    private function recordLogin(User $user, ?string $ip, ?string $userAgent): void
    {
        $user->authLogs()->create([
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'logged_in_at' => now(),
        ]);
    }

    /**
     * Change the password for the given username without requiring approval.
     *
     * @param  array{username: string, password: string}  $data
     *
     * @throws ServiceException
     */
    public function changePassword(array $data): User
    {
        $user = User::query()
            ->where('username', $data['username'])
            ->first();

        if (! $user) {
            throw ServiceException::make(
                message: 'Username tidak ditemukan.',
                statusCode: 422,
                errors: ['username' => ['Username tidak ditemukan.']],
            );
        }

        $user->password = $data['password'];
        $user->failed_login_attempts = 0;
        $user->save();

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
     * Build the exception thrown for a locked account.
     */
    private function lockedException(): ServiceException
    {
        return ServiceException::make(
            message: 'Akun Anda terkunci karena terlalu banyak percobaan login.',
            statusCode: 423,
            errors: ['username' => ['Akun Anda terkunci karena terlalu banyak percobaan login.']],
        );
    }
}
