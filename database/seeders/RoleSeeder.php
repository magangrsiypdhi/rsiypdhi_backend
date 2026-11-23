<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's roles.
     */
    public function run(): void
    {
        Role::query()
            ->whereNotIn('slug', RoleName::values())
            ->delete();

        foreach (RoleName::cases() as $role) {
            Role::updateOrCreate(
                ['slug' => $role->value],
                [
                    'name' => $role,
                    'slug' => $role->value,
                    'description' => $role->label(),
                ],
            );
        }
    }
}
