<?php

namespace App\Http\Services;

use App\Models\RsMenu;

class DashboardLayoutService
{
    public function getMenuListItems(String $formatter)
    {
        $menuList = RsMenu::query()
        ->where("active_status", "=", 1)
        ->get([
            "menu_id", "menu_name", "parent_menu", "menu_form", "menu_url", "menu_no", "menu_image",
	        "menu_level", "active_status", "dir", "setting_user"])
        ->toArray();


        if ($formatter === 'tree') {
            $parsedMenuLsit = $this->parseDashboardMenu($menuList);
            return $parsedMenuLsit;
        }

        return $menuList;

    }

    private function parseDashboardMenu(array $data): array
    {
        $menuMap = [];
        $childrenMap = [];
        $rootIds = [];

        // 1. Buat map berdasarkan menu_id
        foreach ($data as $item) {
            $item['children'] = [];

            $menuMap[$item['menu_id']] = $item;
            $childrenMap[$item['menu_id']] = [];
        }

        // 2. Kelompokkan ID parent dan child
        foreach ($data as $item) {
            $menuId = $item['menu_id'];
            $parentId = $item['parent_menu'];

            if (
                empty($parentId) ||
                !isset($menuMap[$parentId]) ||
                (int) $item['menu_level'] !== (int) $menuMap[$parentId]['menu_level'] + 1
            ) {
                $rootIds[] = $menuId;
                continue;
            }

            $childrenMap[$parentId][] = $menuId;
        }

        // 3. Susun tree secara recursive
        $buildTree = function (string $menuId) use (&$buildTree, &$menuMap, &$childrenMap): array {
            $menu = $menuMap[$menuId];

            foreach ($childrenMap[$menuId] as $childId) {
                $menu['children'][] = $buildTree($childId);
            }

            return $menu;
        };

        // 4. Bangun root beserta seluruh turunannya
        $result = [];

        foreach ($rootIds as $rootId) {
            $result[] = $buildTree($rootId);
        }

        return $result;
    }
}
