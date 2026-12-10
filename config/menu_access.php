<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Menu access by role
    |--------------------------------------------------------------------------
    |
    | Root menu IDs that each role is allowed to see. Use "*" to allow all
    | root menus. Child menus follow their root menu.
    |
    */
    'roles' => [
        'admin' => ['*'],
        'dokter' => ['APO', 'FRO', 'INV', 'KAS', 'KEU', 'RPT', 'SPI'],
        'perawat' => ['FRO'],
    ],
];
