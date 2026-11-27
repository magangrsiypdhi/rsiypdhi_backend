<?php

namespace Database\Seeders;

use App\Exceptions\ServiceException;
use App\Http\Services\SdmwsPasswordHasher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function __construct(
        private readonly SdmwsPasswordHasher $passwordHasher,
    ) {}

    /**
     * Default password used for demo accounts that do not define their own.
     */
    private const DEFAULT_PASSWORD = 'password';

    /**
     * Cached SDMWS hash for the default demo password.
     */
    private const DEFAULT_PASSWORD_HASH = '20445520820448522620452522220447521110008';

    /**
     * Demo accounts seeded into the application.
     *
     * `user_name` is the login username; `user_id` is a 20-character string.
     *
     * @var array<string, array{group_id: string, password?: string, lock_status?: string, change_password?: string}>
     */
    private const USERS = [
        'admin' => [
            'group_id' => 'admin',
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'dokter' => [
            'group_id' => 'dokter',
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'perawat' => [
            'group_id' => 'perawat',
            'lock_status' => '0',
            'change_password' => '0',
        ],
    ];

    /**
     * Seed the application's demo users.
     */
    public function run(): void
    {
        foreach (self::USERS as $username => $data) {
            $password = $data['password'] ?? self::DEFAULT_PASSWORD;

            $user = User::query()->firstOrNew(['user_name' => $username]);

            if (! $user->exists) {
                $user->user_id = strtoupper(Str::random(20));
            }

            try {
                $passwordHash = $this->passwordHasher->hash($password);
            } catch (ServiceException $exception) {
                if ($password !== self::DEFAULT_PASSWORD) {
                    throw $exception;
                }

                $passwordHash = self::DEFAULT_PASSWORD_HASH;
            }

            $user->fill([
                'group_id' => $data['group_id'],
                'password' => $passwordHash,
                'login_status' => '0',
                'lock_status' => $data['lock_status'] ?? '0',
                'change_password' => $data['change_password'] ?? '0',
                'password_date' => now(),
                'user_rule' => '1111',
                'md5' => null,
            ])->save();

            $user->passwordHistories()->firstOrCreate(
                ['password' => $passwordHash],
                ['modidate' => now()],
            );
        }
    }
}
