<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\RsMenu;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seedMenus();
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

    private function userWithRole(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $role->value)->firstOrFail());

        return $user;
    }

    public function test_guest_cannot_access_menu_endpoint(): void
    {
        $this->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertUnauthorized();
    }

    public function test_user_without_role_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertForbidden()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 403);
    }

    public function test_admin_can_see_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithRole(RoleName::Admin))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_dokter_receives_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithRole(RoleName::Dokter))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_perawat_receives_all_root_menus(): void
    {
        $response = $this->actingAs($this->userWithRole(RoleName::Perawat))
            ->getJson('/api/dashboard/layout/menu-items?formatter=tree')
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['APO', 'FRO', 'SYS'],
            collect($response->json('data'))->pluck('menu_id')->all(),
        );
    }

    public function test_list_formatter_returns_all_menus_without_role_filtering(): void
    {
        $response = $this->actingAs($this->userWithRole(RoleName::Dokter))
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
