<?php

namespace Database\Seeders;

use App\Models\RsMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RsMenuSeeder extends Seeder
{
    /**
     * Seed the rs_menu table from the SIMRS menu export.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/rs_menu.csv');

        if (! is_file($path)) {
            throw new RuntimeException("Menu CSV not found at {$path}");
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Unable to open menu CSV at {$path}");
        }

        $headers = fgetcsv($handle);

        if ($headers === false) {
            fclose($handle);

            throw new RuntimeException('Menu CSV is empty.');
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        $columns = array_map(fn (string $header) => strtolower(trim($header)), $headers);

        $menus = [];

        while (($values = fgetcsv($handle)) !== false) {
            if (count($values) !== count($columns)) {
                continue;
            }

            $row = array_combine($columns, $values);
            $level = $this->nullable($row['menu_level']);

            $menus[] = [
                'menu_id' => trim((string) $row['menu_id']),
                'menu_name' => trim((string) $row['menu_name']),
                'parent_menu' => $this->nullable($row['parent_menu']),
                'menu_form' => $this->nullable($row['menu_form']),
                'menu_url' => $this->nullable($row['menu_url']),
                'menu_no' => $this->nullable($row['menu_no']),
                'menu_image' => $this->nullable($row['menu_image']),
                'menu_level' => $level === null ? null : (int) $level,
                'active_status' => $this->nullable($row['active_status']) ?? '1',
                'modiby' => $this->nullable($row['modiby']),
                'modidate' => $this->nullable($row['modidate']),
                'dir' => $this->nullable($row['dir']),
                'setting_user' => $this->nullable($row['setting_user']),
            ];
        }

        fclose($handle);

        DB::transaction(function () use ($menus): void {
            RsMenu::query()->delete();

            foreach (array_chunk($menus, 100) as $chunk) {
                RsMenu::query()->insert($chunk);
            }
        });
    }

    /**
     * Convert empty CSV values to null.
     */
    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
