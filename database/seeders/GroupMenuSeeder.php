<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\GroupMenu;
use App\Models\RsMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GroupMenuSeeder extends Seeder
{
    /**
     * Assign every menu to every group.
     */
    public function run(): void
    {
        $groupIds = Group::query()->pluck('group_id');
        $menuIds = RsMenu::query()->pluck('menu_id');

        if ($groupIds->isEmpty() || $menuIds->isEmpty()) {
            return;
        }

        $modidate = now()->toDateTimeString();
        $rows = [];

        foreach ($groupIds as $groupId) {
            foreach ($menuIds as $menuId) {
                $rows[] = [
                    'group_id' => $groupId,
                    'menu_id' => $menuId,
                    'modiby' => 'seeder',
                    'modidate' => $modidate,
                ];
            }
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                GroupMenu::query()->upsert(
                    $chunk,
                    ['group_id', 'menu_id'],
                    ['modiby', 'modidate'],
                );
            }
        });
    }
}
