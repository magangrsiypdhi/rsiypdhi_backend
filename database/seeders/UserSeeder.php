<?php

namespace Database\Seeders;

use App\Exceptions\ServiceException;
use App\Http\Services\SdmwsPasswordHasher;
use App\Models\RsHistoryPassword;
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
     * @var array<int, array{
     *     user_id?: string,
     *     group_id: string,
     *     user_name: string,
     *     password?: string,
     *     login_status?: string,
     *     last_login?: string|null,
     *     lock_status?: string,
     *     change_password?: string,
     *     password_date?: string|null,
     *     user_rule?: string,
     *     modiby?: string|null,
     *     modidate?: string|null,
     *     default_poli?: string|null,
     *     default_bangsal?: string|null,
     *     dr_id?: string|null,
     *     perawat_id?: string|null,
     *     md5?: string|null,
     *     nik_karyawan?: string|null,
     *     user_asli?: string|null,
     *     menu_user?: string|null,
     * }>
     */
    private const USERS = [
        [
            'user_name' => 'admin',
            'group_id' => 'admin',
            'lock_status' => '0',
            'change_password' => '0',
        ],
        [
            'user_name' => 'dokter',
            'group_id' => 'dokter',
            'lock_status' => '0',
            'change_password' => '0',
        ],
        [
            'user_name' => 'perawat',
            'group_id' => 'perawat',
            'lock_status' => '0',
            'change_password' => '0',
        ],
        [
            'user_id' => 'agus',
            'group_id' => 'rinap',
            'user_name' => 'Agus',
            'login_status' => '1',
            'last_login' => '2024-05-18 19:59:45',
            'lock_status' => '1',
            'change_password' => '1',
            'password_date' => '2017-09-29 09:04:51',
            'user_rule' => '1111',
            'modiby' => 'agus',
            'modidate' => '2017-09-29 09:04:51',
            'default_poli' => '',
            'default_bangsal' => '',
            'dr_id' => '',
            'perawat_id' => '',
            'md5' => null,
            'nik_karyawan' => null,
            'user_asli' => null,
            'menu_user' => null,
        ],
        [
            'user_id' => 'ok_agus',
            'group_id' => 'rjalan',
            'user_name' => 'Agus',
            'login_status' => '1',
            'last_login' => '2024-05-18 19:59:45',
            'lock_status' => '1',
            'change_password' => '1',
            'password_date' => '2017-07-26 07:59:14',
            'user_rule' => '1111',
            'modiby' => 'nashrul',
            'modidate' => '2017-07-26 07:59:14',
            'default_poli' => '',
            'default_bangsal' => '',
            'dr_id' => '',
            'perawat_id' => '',
            'md5' => null,
            'nik_karyawan' => null,
            'user_asli' => null,
            'menu_user' => null,
        ],
    ];

    /**
     * Seed the application's demo users.
     */
    public function run(): void
    {
        foreach (self::USERS as $data) {
            $password = $data['password'] ?? self::DEFAULT_PASSWORD;

            $user = isset($data['user_id'])
                ? User::query()->firstOrNew(['user_id' => $data['user_id']])
                : User::query()->firstOrNew(['user_name' => $data['user_name']]);

            if (! $user->exists && ! isset($data['user_id'])) {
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
                'user_name' => $data['user_name'],
                'group_id' => $data['group_id'],
                'password' => $passwordHash,
                'login_status' => $data['login_status'] ?? '0',
                'last_login' => $data['last_login'] ?? null,
                'lock_status' => $data['lock_status'] ?? '0',
                'change_password' => $data['change_password'] ?? '0',
                'password_date' => $data['password_date'] ?? now(),
                'user_rule' => $data['user_rule'] ?? '1111',
                'modiby' => $data['modiby'] ?? null,
                'modidate' => $data['modidate'] ?? null,
                'default_poli' => $data['default_poli'] ?? null,
                'default_bangsal' => $data['default_bangsal'] ?? null,
                'dr_id' => $data['dr_id'] ?? null,
                'perawat_id' => $data['perawat_id'] ?? null,
                'md5' => $data['md5'] ?? null,
                'nik_karyawan' => $data['nik_karyawan'] ?? null,
                'user_asli' => $data['user_asli'] ?? null,
                'menu_user' => $data['menu_user'] ?? null,
            ])->save();

            RsHistoryPassword::query()->firstOrCreate(
                [
                    'user_id' => $user->user_id,
                    'password' => $passwordHash,
                ],
                ['modidate' => $data['password_date'] ?? now()],
            );
        }
    }
}
