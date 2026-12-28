<?php

namespace Database\Seeders;

use App\Exceptions\ServiceException;
use App\Http\Helpers\SdmwsPasswordHasherHelper;
use App\Models\RsHistoryPassword;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function __construct(
        private readonly SdmwsPasswordHasherHelper $passwordHasher,
    ) {}

    /**
     * Default password used for accounts that do not define their own.
     */
    private const DEFAULT_PASSWORD = 'password';

    /**
     * Cached SDMWS hash for the default password.
     */
    private const DEFAULT_PASSWORD_HASH = '20445520820448522620452522220447521110008';

    /**
     * Accounts seeded into the application.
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
            'user_id' => 'dr_adam',
            'group_id' => 'dokter',
            'user_name' => 'dr_adam',
            'lock_status' => '0',
            'change_password' => '0',
            'dr_id' => 'dr_adam',
        ],
        [
            'user_id' => 'pr_hawa',
            'group_id' => 'perawat',
            'user_name' => 'pr_hawa',
            'lock_status' => '0',
            'change_password' => '0',
            'perawat_id' => 'pr_hawa',
        ],
        [
            'user_id' => 'pr_hawa2',
            'group_id' => 'perawat',
            'user_name' => 'pr_hawa2',
            'lock_status' => '0',
            'change_password' => '0',
            'perawat_id' => 'pr_hawa2',
        ],
    ];

    /**
     * Seed the application's users.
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

            // // NON-ACTIVE
            // RsHistoryPassword::query()->firstOrCreate(
            //     [
            //         'user_id' => $user->user_id,
            //         'password' => $passwordHash,
            //     ],
            //     ['modidate' => $data['password_date'] ?? now()],
            // );
        }
    }
}
