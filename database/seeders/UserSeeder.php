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
     * @var array<string, array{roles: list<RoleName>, password?: string, is_lock?: bool, failed_login_attempts?: int}>
     */
    private const USERS = [
        'admin' => [
            'roles' => [RoleName::Admin],
            'is_lock' => false,
            'failed_login_attempts' => 0,
        ],
        'dokter' => [
            'roles' => [RoleName::Dokter],
            'is_lock' => false,
            'failed_login_attempts' => 0,
        ],
        'perawat' => [
            'roles' => [RoleName::Perawat],
            'is_lock' => false,
            'failed_login_attempts' => 0,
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
                ['username' => $username],
                ['password' => $data['password'] ?? self::DEFAULT_PASSWORD],
            );

            $user->forceFill([
                'is_lock' => $data['is_lock'] ?? false,
                'failed_login_attempts' => $data['failed_login_attempts'] ?? 0,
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
