<?php

namespace App\Http\Services;

use App\Models\RsMenu;

class DashboardLayoutService
{
    /**
     * Get the active menus, optionally formatted as a tree.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMenuListItems(string $formatter = 'tree'): array
    {
        $menuList = RsMenu::query()
            ->where('active_status', '=', 1)
            ->orderBy('menu_no')
            ->get([
                'menu_id', 'menu_name', 'parent_menu', 'menu_form', 'menu_url', 'menu_no', 'menu_image',
                'menu_level', 'active_status', 'dir', 'setting_user',
            ])
            ->toArray();

        if ($formatter !== 'tree') {
            return $menuList;
        }

        return $this->parseDashboardMenu($menuList);
    }

    /**
     * Build the menu tree from parent_menu references.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @return array<int, array<string, mixed>>
     */
    private function parseDashboardMenu(array $data): array
    {
        $menuMap = [];
        $childrenMap = [];
        $rootIds = [];

        foreach ($data as $item) {
            $item['children'] = [];

            $menuMap[$item['menu_id']] = $item;
            $childrenMap[$item['menu_id']] = [];
        }

        foreach ($data as $item) {
            $menuId = $item['menu_id'];
            $parentId = $item['parent_menu'];

            if (
                empty($parentId) ||
                $parentId === $menuId ||
                ! isset($menuMap[$parentId])
            ) {
                $rootIds[] = $menuId;

                continue;
            }

            $childrenMap[$parentId][] = $menuId;
        }

        $buildTree = function (string $menuId) use (&$buildTree, &$menuMap, &$childrenMap): array {
            $menu = $menuMap[$menuId];

            foreach ($childrenMap[$menuId] as $childId) {
                $menu['children'][] = $buildTree($childId);
            }

            return $menu;
        };

        $result = [];

        foreach ($rootIds as $rootId) {
            $result[] = $buildTree($rootId);
        }

        return $result;
    }
}
