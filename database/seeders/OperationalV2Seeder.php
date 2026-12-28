<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\GroupMenu;
use App\Models\RsMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationalV2Seeder extends Seeder
{
    /**
     * Seed the OperationalV2 sidebar menus for the rawat jalan pages.
     *
     * Menu urls use a ":p" placeholder for the dynamic :pasien_id segment
     * (rs.MENU_URL is limited to 50 characters); the sidebar matches those
     * patterns against the current pathname (see app-sidebar.tsx).
     */
    public function run(): void
    {
        $modidate = now()->toDateTimeString();
        $menus = $this->menus($modidate);

        DB::transaction(function () use ($menus, $modidate): void {
            foreach ($menus as $menu) {
                RsMenu::query()->updateOrCreate(['menu_id' => $menu['menu_id']], $menu);
            }

            $groupIds = Group::query()->pluck('group_id');
            $rows = [];

            foreach ($groupIds as $groupId) {
                foreach ($menus as $menu) {
                    $rows[] = [
                        'group_id' => $groupId,
                        'menu_id' => $menu['menu_id'],
                        'modiby' => 'seeder',
                        'modidate' => $modidate,
                    ];
                }
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                GroupMenu::query()->upsert(
                    $chunk,
                    ['group_id', 'menu_id'],
                    ['modiby', 'modidate'],
                );
            }
        });
    }

    /**
     * OperationalV2 menu tree mapped to the rawat jalan routes.
     *
     * @return array<int, array{menu_id: string, menu_name: string, parent_menu: string|null, menu_form: string|null, menu_url: string|null, menu_no: string|null, menu_image: string|null, menu_level: int, active_status: string, modiby: string|null, modidate: string, dir: string|null, setting_user: string|null}>
     */
    private function menus(string $modidate): array
    {
        $pasien = '/dashboard/rawat_jalan/pasien';

        return [
            [
                'menu_id' => 'OPV2',
                'menu_name' => 'OperationalV2',
                'parent_menu' => null,
                'menu_form' => 'ual',
                'menu_url' => null,
                'menu_no' => '99',
                'menu_image' => 'Group',
                'menu_level' => 1,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ',
                'menu_name' => 'Rawat Jalan',
                'parent_menu' => 'OPV2',
                'menu_form' => 'ual',
                'menu_url' => null,
                'menu_no' => '9901',
                'menu_image' => null,
                'menu_level' => 2,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ01',
                'menu_name' => 'Daftar Pasien',
                'parent_menu' => 'OPV2RJ',
                'menu_form' => 'ual',
                'menu_url' => "{$pasien}/list",
                'menu_no' => '990101',
                'menu_image' => 'registration',
                'menu_level' => 3,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ02',
                'menu_name' => 'Rekam Medis',
                'parent_menu' => 'OPV2RJ',
                'menu_form' => 'ual',
                'menu_url' => "{$pasien}/:p/rekam_medis",
                'menu_no' => '990102',
                'menu_image' => 'medical',
                'menu_level' => 3,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ03',
                'menu_name' => 'Asesmen Awal',
                'parent_menu' => 'OPV2RJ',
                'menu_form' => 'ual',
                'menu_url' => "{$pasien}/:p/assesment_awal",
                'menu_no' => '990103',
                'menu_image' => 'assessment',
                'menu_level' => 3,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ04',
                'menu_name' => 'Entry Pemeriksaan',
                'parent_menu' => 'OPV2RJ',
                'menu_form' => 'ual',
                'menu_url' => "{$pasien}/:p/entry_pemeriksaan",
                'menu_no' => '990104',
                'menu_image' => 'vitals',
                'menu_level' => 3,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
            [
                'menu_id' => 'OPV2RJ05',
                'menu_name' => 'Surat',
                'parent_menu' => 'OPV2RJ',
                'menu_form' => 'ual',
                'menu_url' => "{$pasien}/:p/surat",
                'menu_no' => '990105',
                'menu_image' => 'surat',
                'menu_level' => 3,
                'active_status' => '1',
                'modiby' => 'seeder',
                'modidate' => $modidate,
                'dir' => null,
                'setting_user' => null,
            ],
        ];
    }
}
