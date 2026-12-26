<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use stdClass;

class DashboardLayoutService
{
    /**
     * Get the authenticated user's accessible menus.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMenuListItems(
        stdClass $currentUser,
        string $formatter = 'tree',
    ): array {
        $userId = $currentUser->user_id ?? $currentUser->id ?? null;

        if (blank($userId)) {
            return [];
        }

        $menuList = array_map(
            fn (object $menu): array => (array) $menu,
            DB::select(<<<'SQL'
                SELECT
                    -- rs_group
                    rs_group.group_id AS group_id,
                    rs_group.group_name AS group_name,

                    -- rs_group_menu
                    rs_group_menu.menu_id AS menu_id,

                    -- rs_menu
                    rs_menu.parent_menu AS parent_menu,
                    rs_menu.menu_name AS menu_name,
                    rs_menu.menu_form AS menu_form,
                    rs_menu.menu_url AS menu_url,
                    rs_menu.menu_level AS menu_level,
                    rs_menu.active_status AS menu_active_status,
                    rs_menu.setting_user AS menu_setting_user,
                    rs_menu.dir AS menu_dir,
                    rs_menu.modidate AS menu_modidate,
                    rs_menu.modiby AS menu_modiby,
                    rs_menu.menu_image AS menu_image,
                    rs_menu.menu_no AS menu_no

                FROM rs.rs_user
                    LEFT JOIN rs.rs_group
                        ON rs_group.group_id = rs_user.group_id

                    LEFT JOIN rs.rs_group_menu
                        ON rs_group_menu.group_id = rs_group.group_id

                    LEFT JOIN rs.rs_menu
                        ON rs_menu.menu_id = rs_group_menu.menu_id

                WHERE rs_user.user_id = ?
                ORDER BY rs_menu.menu_level ASC
                SQL,
                [$userId],
            ),
        );

        $menuList = array_values(array_filter(
            $menuList,
            fn (array $menu): bool => filled($menu['menu_id'] ?? null),
        ));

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
            $parentId = $item['parent_menu'] ?? null;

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
