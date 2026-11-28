<?php

namespace Tests\Feature;

use App\Enums\GroupName;
use App\Models\GroupMenu;
use App\Models\RsMenu;
use App\Models\User;
use Database\Seeders\GroupMenuSeeder;
use Database\Seeders\GroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GroupSeeder::class);
        $this->seedMenus();
        $this->seed(GroupMenuSeeder::class);
    }

    private function seedMenus(): void
    {
        $menus = [
            ['menu_id' => 'APO', 'menu_name' => 'Apotik', 'menu_no' => '03', 'menu_level' => 1],
            ['menu_id' => 'APO01', 'menu_name' => 'Entri Resep', 'parent_menu' => 'APO', 'menu_no' => '0301', 'menu_level' => 2],
            ['menu_id' => 'FRO', 'menu_name' => 'Operasional', 'menu_no' => '02', 'menu_level' => 1],
            ['menu_id' => 'FRO01', 'menu_name' => 'Informasi', 'parent_menu' => 'FRO', 'menu_no' => '0201', 'menu_level' => 2],
            ['menu_id' => 'SYS', 'menu_name' => 'Sistem', 'menu_no' => '01', 'menu_level' => 1],
            ['menu_id' => 'SYS01', 'menu_name' => 'Admin', 'parent_menu' => 'SYS', 'menu_no' => '0101', 'menu_level' => 2],
        ];

        foreach ($menus as $menu) {
            RsMenu::query()->create([
                'active_status' => '1',
                ...$menu,
            ]);
        }
    }

    private function userWithGroup(GroupName $group): User
    {
        return User::factory()->create([
            'group_id' => $group->value,
        ]);
    }

    public function test_guest_cannot_access_menu_endpoint(): void
    {
        $this->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertUnauthorized();
    }

    public function test_user_without_group_receives_empty_menu_list(): void
    {
        $user = User::factory()->create(['group_id' => null]);

        $this->actingAs($user)
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_code', 200)
            ->assertJsonPath('data', []);
    }

    public function test_admin_group_can_see_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithGroup(GroupName::Admin))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_dokter_group_receives_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithGroup(GroupName::Dokter))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_perawat_group_receives_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithGroup(GroupName::Perawat))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_menu_list_is_filtered_by_the_user_group(): void
    {
        GroupMenu::query()
            ->where('group_id', GroupName::Dokter->value)
            ->whereIn('menu_id', ['APO', 'APO01'])
            ->delete();

        $response = $this->actingAs($this->userWithGroup(GroupName::Dokter))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_list_formatter_returns_mapped_menus_without_children(): void
    {
        $response = $this->actingAs($this->userWithGroup(GroupName::Dokter))
            ->getJson('/api/dashboard/layout/menu-items?formatter=list')
            ->assertOk();

        $menus = collect($response->json('data'));

        $this->assertTrue($menus->every(fn (array $menu) => ! array_key_exists('children', $menu)));
        $this->assertEqualsCanonicalizing(
            ['APO', 'APO01', 'FRO', 'FRO01', 'SYS', 'SYS01'],
            $menus->pluck('menu_id')->all(),
        );
    }
}
