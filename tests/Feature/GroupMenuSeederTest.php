<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\RsMenu;
use Database\Seeders\GroupMenuSeeder;
use Database\Seeders\GroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupMenuSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_menu_seeder_assigns_every_menu_to_every_group(): void
    {
        $this->seed(GroupSeeder::class);

        RsMenu::query()->create(['menu_id' => 'M1', 'menu_name' => 'Menu 1']);
        RsMenu::query()->create(['menu_id' => 'M2', 'menu_name' => 'Menu 2']);

        $this->seed(GroupMenuSeeder::class);

        $groupCount = Group::query()->count();
        $menuCount = RsMenu::query()->count();

        $this->assertSame($groupCount * $menuCount, DB::table('rs_group_menu')->count());
    }

    public function test_group_menu_seeder_is_idempotent(): void
    {
        $this->seed(GroupSeeder::class);
        RsMenu::query()->create(['menu_id' => 'M1', 'menu_name' => 'Menu 1']);

        $this->seed(GroupMenuSeeder::class);
        $this->seed(GroupMenuSeeder::class);

        $this->assertSame(Group::query()->count(), DB::table('rs_group_menu')->count());
    }
}
