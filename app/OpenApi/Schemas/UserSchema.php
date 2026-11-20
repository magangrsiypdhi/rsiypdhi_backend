<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'User',
    type: 'object',
    description: 'A registered user with the roles assigned to it.',
    required: ['id', 'name', 'email'],
    properties: [
        'id' => new OA\Schema(type: 'string', format: 'uuid', example: '01A1F7B3-1427-77DB-A900-B1D4687BC20E'),
        'name' => new OA\Schema(type: 'string', example: 'Jane Doe'),
        'email' => new OA\Schema(type: 'string', format: 'email', example: 'jane@example.com'),
        'email_verified_at' => new OA\Schema(type: 'string', format: 'date-time', nullable: true, example: null),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:44:30.887000Z'),
        'updated_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:44:30.887000Z'),
        'roles' => new OA\Schema(
            type: 'array',
            items: new OA\Schema(ref: '#/components/schemas/Role'),
        ),
    ],
)]
final class UserSchema {}
