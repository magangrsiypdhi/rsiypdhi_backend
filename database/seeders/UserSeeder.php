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
     * @var array<string, array{roles: list<RoleName>, password?: string, lock_status?: string, change_password?: string}>
     */
    private const USERS = [
        'admin' => [
            'roles' => [RoleName::Admin],
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'dokter' => [
            'roles' => [RoleName::Dokter],
            'lock_status' => '0',
            'change_password' => '0',
        ],
        'perawat' => [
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
            $user = User::firstOrCreate(
                ['user_name' => $username],
                [
                    'group_id' => '1',
                    'password' => $data['password'] ?? self::DEFAULT_PASSWORD,
                    'login_status' => '0',
                    'lock_status' => '0',
                    'change_password' => '0',
                    'password_date' => now(),
                    'user_rule' => $data['roles'][0]->value,
                ],
            );

            $user->forceFill([
                'group_id' => '1',
                'login_status' => '0',
                'lock_status' => $data['lock_status'] ?? '0',
                'change_password' => $data['change_password'] ?? '0',
                'user_rule' => $data['roles'][0]->value,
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
