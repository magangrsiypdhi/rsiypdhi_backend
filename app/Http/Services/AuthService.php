<?php

namespace App\Http\Services;

use App\Enums\GroupName;
use App\Exceptions\ServiceException;
use App\Models\RsLogLogin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthService
{
    /**
     * Maximum number of failed login attempts before the account is locked.
     */
    private const MAX_ATTEMPTS = 3;

    /**
     * Number of minutes a failed login attempt is remembered.
     */
    private const ATTEMPT_WINDOW_MINUTES = 15;

    public function __construct(
        private readonly SdmwsPasswordHasher $passwordHasher,
    ) {}

    /**
     * Register a new user with the default group.
     *
     * @param  array{username: string, password: string}  $data
     */
    public function register(array $data, ?string $ip = null, ?string $userAgent = null): User
    {
        $passwordHash = $this->passwordHasher->hash($data['password']);

        return DB::transaction(function () use ($data, $ip, $passwordHash): User {
            $user = User::create([
                'user_name' => $data['username'],
                'group_id' => GroupName::defaults()[0]->value,
                'password' => $passwordHash,
                'login_status' => '0',
                'lock_status' => '0',
                'change_password' => '0',
                'password_date' => now(),
                'user_rule' => '1111',
                'md5' => null,
            ]);

            $this->recordLogin($user, $ip);

            $user->passwordHistories()->create([
                'password' => $passwordHash,
                'modidate' => now(),
            ]);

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
            ->where('user_name', $credentials['username'])
            ->first();

        if ($user?->isLocked()) {
            throw $this->lockedException();
        }

        $attemptKey = $this->attemptKey($credentials['username']);

        if (! $user || ! $this->passwordMatches($user, $credentials['password'])) {
            if ($user) {
                $attempts = ((int) Cache::get($attemptKey, 0)) + 1;
                Cache::put($attemptKey, $attempts, now()->addMinutes(self::ATTEMPT_WINDOW_MINUTES));

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $user->forceFill(['lock_status' => '1'])->save();
                    Cache::forget($attemptKey);

                    throw $this->lockedException();
                }
            }

            throw ServiceException::make(
                message: 'Username atau password salah.',
                statusCode: 422,
            );
        }

        Cache::forget($attemptKey);

        $attributes = [
            'login_status' => '1',
            'last_login' => now(),
        ];

        if (! $this->isSdmwsHash($user->password)) {
            try {
                $attributes['password'] = $this->passwordHasher->hash($credentials['password']);
                $attributes['md5'] = null;
            } catch (ServiceException $exception) {
                Log::warning('Unable to upgrade legacy password hash.', [
                    'user_id' => $user->user_id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $user->forceFill($attributes)->save();

        Auth::guard('web')->login($user, $remember);

        $this->recordLogin($user, $ip);

        return $user;
    }

    /**
     * Record a successful login for the user.
     */
    private function recordLogin(User $user, ?string $ip): void
    {
        RsLogLogin::create([
            'username' => $user->user_name,
            'jam_login' => now(),
            'versi_simrs' => config('app.version', '1.0.0'),
            'ip_address' => $ip,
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
            ->where('user_name', $data['username'])
            ->first();

        if (! $user) {
            throw ServiceException::make(
                message: 'Username tidak ditemukan.',
                statusCode: 422,
                errors: ['username' => ['Username tidak ditemukan.']],
            );
        }

        $passwordHash = $this->passwordHasher->hash($data['password']);

        if ($this->usesPreviousPassword($user, $data['password'], $passwordHash)) {
            throw ServiceException::make(
                message: 'Password baru tidak boleh sama dengan password sebelumnya.',
                statusCode: 422,
                errors: ['password' => ['Password baru tidak boleh sama dengan password sebelumnya.']],
            );
        }

        DB::transaction(function () use ($user, $passwordHash): void {
            $user->forceFill([
                'password' => $passwordHash,
                'md5' => null,
                'password_date' => now(),
                'change_password' => '0',
                'lock_status' => '0',
            ])->save();

            $user->passwordHistories()->create([
                'password' => $passwordHash,
                'modidate' => now(),
            ]);
        });

        Cache::forget($this->attemptKey($data['username']));

        return $user;
    }

    /**
     * Log the authenticated user out.
     */
    public function logout(): void
    {
        $user = Auth::guard('web')->user();

        if ($user) {
            $user->forceFill(['login_status' => '0'])->save();

            RsLogLogin::query()
                ->where('username', $user->user_name)
                ->whereNull('jam_logout')
                ->latest('jam_login')
                ->first()
                ?->update(['jam_logout' => now()]);
        }

        Auth::guard('web')->logout();
    }

    /**
     * Determine whether the plain password matches the stored SDMWS, legacy MD5, or bcrypt hash.
     */
    private function passwordMatches(User $user, string $plain): bool
    {
        if ($this->isBcryptHash($user->password)) {
            return Hash::check($plain, $user->password);
        }

        if ($this->isSdmwsHash($user->password)) {
            return $this->passwordHasher->check($plain, $user->password);
        }

        $digest = md5($plain);

        if (filled($user->md5) && hash_equals(mb_strtoupper($user->md5), mb_strtoupper($digest))) {
            return true;
        }

        // Some legacy rows store the MD5 digest directly in the password column.
        return filled($user->password) && hash_equals(mb_strtolower($user->password), $digest);
    }

    /**
     * Determine whether the plain password matches the current or any previous password.
     */
    private function usesPreviousPassword(User $user, string $plain, string $newHash): bool
    {
        if ($this->isSdmwsHash($user->password)) {
            if (hash_equals($user->password, $newHash)) {
                return true;
            }
        } elseif ($this->passwordMatches($user, $plain)) {
            return true;
        }

        foreach ($user->passwordHistories()->get() as $history) {
            if ($this->isBcryptHash($history->password)) {
                if (Hash::check($plain, $history->password)) {
                    return true;
                }

                continue;
            }

            if ($this->isMd5Hash($history->password)) {
                if (hash_equals(mb_strtolower($history->password), md5($plain))) {
                    return true;
                }

                continue;
            }

            if (hash_equals($history->password, $newHash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the stored hash is a bcrypt hash.
     */
    private function isBcryptHash(?string $hash): bool
    {
        return is_string($hash) && preg_match('/^\$2[aby]\$/', $hash) === 1;
    }

    /**
     * Determine whether the stored hash is a legacy MD5 digest.
     */
    private function isMd5Hash(?string $hash): bool
    {
        return is_string($hash) && preg_match('/^[a-f0-9]{32}$/i', $hash) === 1;
    }

    /**
     * Determine whether the stored hash comes from the SDMWS service.
     */
    private function isSdmwsHash(?string $hash): bool
    {
        return is_string($hash)
            && $hash !== ''
            && ! $this->isBcryptHash($hash)
            && ! $this->isMd5Hash($hash);
    }

    /**
     * Build the cache key used to count failed login attempts.
     */
    private function attemptKey(string $username): string
    {
        return 'login-attempts:'.mb_strtolower($username);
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
