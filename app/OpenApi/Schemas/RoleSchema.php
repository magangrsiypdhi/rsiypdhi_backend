<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'Role',
    type: 'object',
    description: 'A role that can be assigned to a user.',
    required: ['id', 'name', 'slug'],
    properties: [
        'id' => new OA\Schema(type: 'string', format: 'uuid', example: '01A1F7AD-4D1B-770E-BE45-00D06C64254D'),
        'name' => new OA\Schema(type: 'string', enum: ['user', 'admin', 'superadmin', 'doctor', 'patient'], example: 'user'),
        'slug' => new OA\Schema(type: 'string', example: 'user'),
        'description' => new OA\Schema(type: 'string', nullable: true, example: 'User'),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
        'updated_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2026-11-20T06:38:12.250000Z'),
    ],
)]
final class RoleSchema {}
