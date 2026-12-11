<?php

namespace App\Http\Services;

use App\Enums\GroupName;
use App\Exceptions\ServiceException;
use App\Models\RsHistoryPassword;
use App\Models\RsLogLogin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthService
{
    private const MAX_ATTEMPTS = 3;

    private const ATTEMPT_WINDOW_MINUTES = 15;

    public function __construct(
        private readonly SdmwsPasswordHasher $passwordHasher,
    ) {}

    public function register(array $data, ?string $ip = null, ?string $userAgent = null): User
    {
        $passwordHash = $this->passwordHasher->hash($data['password']);

        return DB::transaction(function () use ($data, $ip, $passwordHash): User {
            $user = User::create([
                'user_id' => strtoupper(Str::random(20)),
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

            RsLogLogin::create([
                'username' => $user->user_id,
                'jam_login' => now(),
                'versi_simrs' => config('app.version', '1.0.0'),
                'ip_address' => $ip,
            ]);

            RsHistoryPassword::create([
                'user_id' => $user->user_id,
                'password' => $passwordHash,
                'modidate' => now(),
            ]);

            return $user;
        });
    }

    public function login(array $credentials, bool $remember = false, ?string $ip = null, ?string $userAgent = null): User
    {
        $user = User::query()
            ->where('user_id', $credentials['user_id'])
            ->first();

        if ($user && in_array(strtolower((string) $user->lock_status), ['1', 'true', 'locked', 'y'], true)) {
            throw ServiceException::make(
                message: 'Akun Anda terkunci karena terlalu banyak percobaan login.',
                statusCode: 423,
                errors: ['user_id' => ['Akun Anda terkunci karena terlalu banyak percobaan login.']],
            );
        }

        $attemptKey = 'login-attempts:'.mb_strtolower($credentials['user_id']);

        $storedPassword = $user?->password;
        $isBcryptHash = is_string($storedPassword) && preg_match('/^\$2[aby]\$/', $storedPassword) === 1;
        $isMd5Hash = is_string($storedPassword) && preg_match('/^[a-f0-9]{32}$/i', $storedPassword) === 1;
        $isSdmwsHash = is_string($storedPassword) && $storedPassword !== '' && ! $isBcryptHash && ! $isMd5Hash;

        if (! $user) {
            $passwordMatches = false;
        } elseif ($isBcryptHash) {
            $passwordMatches = Hash::check($credentials['password'], $storedPassword);
        } elseif ($isSdmwsHash) {
            $passwordMatches = hash_equals($storedPassword, $this->passwordHasher->hash($credentials['password']));
        } else {
            $digest = md5($credentials['password']);
            $passwordMatches = (filled($user->md5) && hash_equals(mb_strtoupper($user->md5), mb_strtoupper($digest)))
                || (filled($storedPassword) && hash_equals(mb_strtolower($storedPassword), $digest));
        }

        if (! $user || ! $passwordMatches) {
            if ($user) {
                $attempts = ((int) Cache::get($attemptKey, 0)) + 1;
                Cache::put($attemptKey, $attempts, now()->addMinutes(self::ATTEMPT_WINDOW_MINUTES));

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $user->forceFill(['lock_status' => '1'])->save();
                    Cache::forget($attemptKey);

                    throw ServiceException::make(
                        message: 'Akun Anda terkunci karena terlalu banyak percobaan login.',
                        statusCode: 423,
                        errors: ['user_id' => ['Akun Anda terkunci karena terlalu banyak percobaan login.']],
                    );
                }
            }

            throw ServiceException::make(
                message: 'User ID atau password salah.',
                statusCode: 422,
            );
        }

        Cache::forget($attemptKey);

        $attributes = [
            'login_status' => '1',
            'last_login' => now(),
        ];

        if (! $isSdmwsHash) {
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

        RsLogLogin::create([
            'username' => $user->user_id,
            'jam_login' => now(),
            'versi_simrs' => config('app.version', '1.0.0'),
            'ip_address' => $ip,
        ]);

        return $user;
    }

    public function changeOwnPassword(array $data): User
    {
        $user = User::query()
            ->where('user_id', $data['user_id'])
            ->first();

        if (! $user) {
            throw ServiceException::make(
                message: 'User ID tidak ditemukan.',
                statusCode: 422,
                errors: ['user_id' => ['User ID tidak ditemukan.']],
            );
        }

        $passwordHash = $this->passwordHasher->hash($data['password']);

        $storedPassword = $user->password;
        $isBcryptHash = is_string($storedPassword) && preg_match('/^\$2[aby]\$/', $storedPassword) === 1;
        $isMd5Hash = is_string($storedPassword) && preg_match('/^[a-f0-9]{32}$/i', $storedPassword) === 1;
        $isSdmwsHash = is_string($storedPassword) && $storedPassword !== '' && ! $isBcryptHash && ! $isMd5Hash;

        if ($isSdmwsHash) {
            $usedBefore = hash_equals($storedPassword, $passwordHash);
        } elseif ($isBcryptHash) {
            $usedBefore = Hash::check($data['password'], $storedPassword);
        } else {
            $digest = md5($data['password']);
            $usedBefore = (filled($user->md5) && hash_equals(mb_strtoupper($user->md5), mb_strtoupper($digest)))
                || (filled($storedPassword) && hash_equals(mb_strtolower($storedPassword), $digest));
        }

        if (! $usedBefore) {
            foreach (RsHistoryPassword::query()->where('user_id', $user->user_id)->get() as $history) {
                $historyPassword = $history->password;

                if (is_string($historyPassword) && preg_match('/^\$2[aby]\$/', $historyPassword) === 1) {
                    if (Hash::check($data['password'], $historyPassword)) {
                        $usedBefore = true;

                        break;
                    }

                    continue;
                }

                if (is_string($historyPassword) && preg_match('/^[a-f0-9]{32}$/i', $historyPassword) === 1) {
                    if (hash_equals(mb_strtolower($historyPassword), md5($data['password']))) {
                        $usedBefore = true;

                        break;
                    }

                    continue;
                }

                if (hash_equals((string) $historyPassword, $passwordHash)) {
                    $usedBefore = true;

                    break;
                }
            }
        }

        if ($usedBefore) {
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

            RsHistoryPassword::create([
                'user_id' => $user->user_id,
                'password' => $passwordHash,
                'modidate' => now(),
            ]);
        });

        Cache::forget('login-attempts:'.mb_strtolower($data['user_id']));

        return $user;
    }

    public function logout(): void
    {
        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        if ($user) {
            $user->forceFill([
                'login_status' => '0',
            ])->save();

            RsLogLogin::query()
                ->where('username', $user->user_id)
                ->whereNull('jam_logout')
                ->latest('jam_login')
                ->first()
                ?->update(['jam_logout' => now()]);
        }

        Auth::guard('web')->logout();
    }

    public function getCurrentUser(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            throw ServiceException::make(
                message: 'Unauthenticated.',
                statusCode: 401,
            );
        }

        $data = $user->attributesToArray();
        $data['id'] = $user->user_id;
        $data['username'] = $user->user_name;
        $data['groups'] = $user->group ? [[
            'id' => $user->group->group_id,
            'name' => $user->group->group_name,
            'description' => $user->group->group_name,
            'modiby' => $user->group->modiby,
            'modidate' => $user->group->modidate,
        ]] : [];

        return $data;
    }
}
