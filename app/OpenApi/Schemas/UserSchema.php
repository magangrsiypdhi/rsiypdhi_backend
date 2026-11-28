<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'User',
    type: 'object',
    description: 'An RSIPDHI user (rs_user) with group-derived roles.',
    required: ['id', 'username', 'user_id', 'user_name'],
    properties: [
        'id' => new OA\Schema(type: 'string', maxLength: 20, example: 'A1B2C3D4E5F6G7H8I9J0'),
        'username' => new OA\Schema(type: 'string', example: 'jane', description: 'Alias of user_name.'),
        'user_id' => new OA\Schema(type: 'string', maxLength: 20, example: 'A1B2C3D4E5F6G7H8I9J0'),
        'user_name' => new OA\Schema(type: 'string', example: 'jane'),
        'group_id' => new OA\Schema(type: 'string', nullable: true, example: 'perawat'),
        'login_status' => new OA\Schema(type: 'string', example: '0'),
        'lock_status' => new OA\Schema(type: 'string', example: '0'),
        'user_rule' => new OA\Schema(type: 'string', nullable: true, example: '1111'),
        'last_login' => new OA\Schema(type: 'string', format: 'date-time', nullable: true),
        'roles' => new OA\Schema(
            type: 'array',
            items: new OA\Schema(ref: '#/components/schemas/Role'),
        ),
    ],
)]
final class UserSchema {}
