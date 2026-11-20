<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Demo accounts seeded into the application.
     *
     * @var array<string, array{name: string, roles: list<RoleName>}>
     */
    private const USERS = [
        'test@example.com' => ['name' => 'Test User', 'roles' => [RoleName::SuperAdmin]],
        'admin@example.com' => ['name' => 'Admin', 'roles' => [RoleName::Admin]],
        'doctor@example.com' => ['name' => 'Doctor', 'roles' => [RoleName::Doctor]],
        'patient@example.com' => ['name' => 'Patient', 'roles' => [RoleName::User, RoleName::Patient]],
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
                ['name' => $data['name'], 'password' => 'password'],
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
