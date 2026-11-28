<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'Role',
    type: 'object',
    description: 'A group-derived role exposed for frontend compatibility.',
    required: ['id', 'name', 'slug'],
    properties: [
        'id' => new OA\Schema(type: 'string', maxLength: 10, example: 'admin'),
        'name' => new OA\Schema(type: 'string', enum: ['admin', 'dokter', 'perawat'], example: 'admin'),
        'slug' => new OA\Schema(type: 'string', example: 'admin'),
        'description' => new OA\Schema(type: 'string', nullable: true, example: 'Admin'),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
        'updated_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
    ],
)]
final class RoleSchema {}
