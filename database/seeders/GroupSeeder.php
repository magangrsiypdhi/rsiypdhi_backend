<?php

namespace Database\Seeders;

use App\Enums\GroupName;
use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    /**
     * Seed the application's user groups.
     */
    public function run(): void
    {
        foreach (GroupName::cases() as $group) {
            Group::query()->updateOrCreate(
                ['group_id' => $group->value],
                [
                    'group_name' => $group->label(),
                    'modidate' => now(),
                ],
            );
        }
    }
}
