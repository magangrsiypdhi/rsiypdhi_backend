<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'User',
    type: 'object',
    description: 'An RSIPDHI user (rs_user) with the roles assigned to it.',
    required: ['id', 'username', 'user_id', 'user_name'],
    properties: [
        'id' => new OA\Schema(type: 'string', format: 'uuid', example: '01A1F7B3-1427-77DB-A900-B1D4687BC20E'),
        'username' => new OA\Schema(type: 'string', example: 'jane', description: 'Alias of user_name.'),
        'user_id' => new OA\Schema(type: 'string', format: 'uuid', example: '01A1F7B3-1427-77DB-A900-B1D4687BC20E'),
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
