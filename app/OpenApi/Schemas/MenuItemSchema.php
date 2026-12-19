<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MenuItem',
    type: 'object',
    description: 'A row of rs_menu joined with rs_group and rs_group_menu. With formatter=tree each item also carries nested children.',
    properties: [
        new OA\Property(property: 'group_id', type: 'string', nullable: true, example: 'admin'),
        new OA\Property(property: 'group_name', type: 'string', nullable: true, example: 'Administrator'),
        new OA\Property(property: 'menu_id', type: 'string', nullable: true, example: '02114'),
        new OA\Property(property: 'parent_menu', type: 'string', nullable: true, example: '0211'),
        new OA\Property(property: 'menu_name', type: 'string', nullable: true, example: 'Entry Pemeriksaan'),
        new OA\Property(property: 'menu_form', type: 'string', nullable: true, example: 'frmEntryPemeriksaan'),
        new OA\Property(property: 'menu_url', type: 'string', nullable: true, example: '/rawat-jalan/entry-pemeriksaan'),
        new OA\Property(property: 'menu_level', type: 'integer', nullable: true, example: 3),
        new OA\Property(property: 'menu_active_status', type: 'string', nullable: true, example: '1'),
        new OA\Property(property: 'menu_setting_user', type: 'string', nullable: true),
        new OA\Property(property: 'menu_dir', type: 'string', nullable: true),
        new OA\Property(property: 'menu_modidate', type: 'string', nullable: true),
        new OA\Property(property: 'menu_modiby', type: 'string', nullable: true),
        new OA\Property(property: 'menu_image', type: 'string', nullable: true),
        new OA\Property(property: 'menu_no', type: 'string', nullable: true, example: '02114a'),
        new OA\Property(
            property: 'children',
            type: 'array',
            description: 'Nested child menus. Only present with formatter=tree.',
            items: new OA\Items(ref: '#/components/schemas/MenuItem'),
        ),
    ],
)]
final class MenuItemSchema {}
