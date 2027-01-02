<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\RsMenu;
use Database\Seeders\GroupMenuSeeder;
use Database\Seeders\GroupSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GroupMenuSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.RS_GROUP', function (Blueprint $table): void {
            $table->string('group_id')->primary();
            $table->string('group_name')->nullable();
            $table->string('modiby')->nullable();
            $table->string('modidate')->nullable();
        });

        Schema::create('rs.RS_MENU', function (Blueprint $table): void {
            $table->string('menu_id')->primary();
            $table->string('menu_name')->nullable();
            $table->string('parent_menu')->nullable();
            $table->string('modiby')->nullable();
            $table->string('modidate')->nullable();
        });

        Schema::create('rs.RS_GROUP_MENU', function (Blueprint $table): void {
            $table->string('group_id');
            $table->string('menu_id');
            $table->string('modiby')->nullable();
            $table->string('modidate')->nullable();
            $table->primary(['group_id', 'menu_id']);
        });
    }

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
