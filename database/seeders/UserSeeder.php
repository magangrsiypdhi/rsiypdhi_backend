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
     * @var array<string, array{name: string, roles: list<RoleName>, password?: string}>
     */
    private const USERS = [
        'test@example.com' => ['name' => 'Test User', 'roles' => [RoleName::SuperAdmin]],
        'admin@example.com' => ['name' => 'Admin', 'roles' => [RoleName::Admin]],
        'doctor@example.com' => ['name' => 'Doctor', 'roles' => [RoleName::Doctor]],
        'patient@example.com' => ['name' => 'Patient', 'roles' => [RoleName::User, RoleName::Patient]],
        'aliefkhairul@gmail.com' => ['name' => 'Alief Khairul', 'roles' => [RoleName::SuperAdmin], 'password' => 'password123'],
    ];

    /**
     * Seed the application's demo users.
     */
    public function run(): void
    {
        $roles = Role::query()->get()->keyBy('slug');

        foreach (self::USERS as $email => $data) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $data['name'], 'password' => $data['password'] ?? self::DEFAULT_PASSWORD],
            );

            $user->roles()->syncWithoutDetaching(
                array_map(
                    fn (RoleName $role) => $roles->get($role->value)->id,
                    $data['roles'],
                ),
            );
        }
    }
}
