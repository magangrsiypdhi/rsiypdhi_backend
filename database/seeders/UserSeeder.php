<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Default password used for demo accounts that do not define their own.
     */
    private const DEFAULT_PASSWORD = 'password';

    /**
     * Demo accounts seeded into the application.
     *
     * `user_name` is the login username; `user_id` is generated as a UUID.
     *
     * @var array<string, array{group_id: string, roles: list<RoleName>, password?: string, lock_status?: string, change_password?: string}>
     */
    private const USERS = [
        'admin' => [
            'group_id' => 'admin',
            'roles' => [RoleName::Admin],
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'dokter' => [
            'group_id' => 'dokter',
            'roles' => [RoleName::Dokter],
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'perawat' => [
            'group_id' => 'perawat',
            'roles' => [RoleName::Perawat],
            'lock_status' => '0',
            'change_password' => '0',
        ],
    ];

    /**
     * Seed the application's demo users.
     */
    public function run(): void
    {
        $roles = Role::query()->get()->keyBy('slug');

        foreach (self::USERS as $username => $data) {
            $password = $data['password'] ?? self::DEFAULT_PASSWORD;

            $user = User::firstOrCreate(
                ['user_name' => $username],
                [
                    'group_id' => $data['group_id'],
                    'password' => $password,
                    'login_status' => '0',
                    'lock_status' => '0',
                    'change_password' => '0',
                    'password_date' => now(),
                    'user_rule' => '1111',
                    'md5' => md5($password),
                ],
            );

            $user->forceFill([
                'group_id' => $data['group_id'],
                'login_status' => '0',
                'lock_status' => $data['lock_status'] ?? '0',
                'change_password' => $data['change_password'] ?? '0',
                'user_rule' => '1111',
                'md5' => md5($password),
            ])->save();

            $user->roles()->sync(
                array_map(
                    fn (RoleName $role) => $roles->get($role->value)->id,
                    $data['roles'],
                ),
            );
        }
    }
}
