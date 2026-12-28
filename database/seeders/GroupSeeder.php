<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    /**
     * Application user groups keyed by group id with their display label.
     *
     * @var array<string, string>
     */
    private const GROUPS = [
        'admin' => 'Admin',
        'dokter' => 'Dokter',
        'perawat' => 'Perawat',
        'rinap' => 'Rawat Inap',
        'rjalan' => 'Rawat Jalan',
    ];

    /**
     * Seed the application's user groups.
     */
    public function run(): void
    {
        foreach (self::GROUPS as $groupId => $groupName) {
            Group::query()->updateOrCreate(
                ['group_id' => $groupId],
                [
                    'group_name' => $groupName,
                    'modidate' => now(),
                ],
            );
        }
    }
}
