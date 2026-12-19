<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Role',
    type: 'object',
    description: 'A group-derived role exposed for frontend compatibility.',
    required: ['id', 'name', 'slug'],
    properties: [
        new OA\Property(property: 'id', type: 'string', maxLength: 10, example: 'admin'),
        new OA\Property(property: 'name', type: 'string', enum: ['admin', 'dokter', 'perawat'], example: 'admin'),
        new OA\Property(property: 'slug', type: 'string', example: 'admin'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Admin'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
    ],
)]
final class RoleSchema {}
