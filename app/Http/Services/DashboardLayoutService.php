<?php

namespace App\Http\Services;

use App\Models\GroupMenu;
use App\Models\RsMenu;

class DashboardLayoutService
{
    public function getMenuListItems(mixed $currentUser, string $formatter = 'tree'): array
    {

        $userGroupIds = array_map(fn ($group) => $group['id'], $currentUser['groups']);

        $rsGroupMenuIds = GroupMenu::query()
            ->whereIn('group_id', $userGroupIds)
            ->pluck('menu_id')
            ->toArray();

        $menuList = RsMenu::query()
            ->whereIn('menu_id', $rsGroupMenuIds)
            ->get([
                'menu_id', 'menu_name', 'parent_menu', 'menu_form', 'menu_url', 'menu_no', 'menu_image',
                'menu_level', 'active_status', 'dir', 'setting_user',
            ])
            ->toArray();

        if ($formatter !== 'tree') {
            return $menuList;
        }

        $menuMap = [];
        $childrenMap = [];
        $rootIds = [];

        foreach ($menuList as $item) {
            $item['children'] = [];

            $menuMap[$item['menu_id']] = $item;
            $childrenMap[$item['menu_id']] = [];
        }

        foreach ($menuList as $item) {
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
