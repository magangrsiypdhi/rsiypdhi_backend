<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'User',
    type: 'object',
    description: 'A registered user with the roles assigned to it.',
    required: ['id', 'username'],
    properties: [
        'id' => new OA\Schema(type: 'string', format: 'uuid', example: '01A1F7B3-1427-77DB-A900-B1D4687BC20E'),
        'username' => new OA\Schema(type: 'string', example: 'jane'),
        'is_lock' => new OA\Schema(type: 'boolean', example: false),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:44:30.887000Z'),
        'updated_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:44:30.887000Z'),
        'roles' => new OA\Schema(
            type: 'array',
            items: new OA\Schema(ref: '#/components/schemas/Role'),
        ),
    ],
)]
final class UserSchema {}
