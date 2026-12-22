<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    description: 'An RSIPDHI user (rs_user) with group-derived roles.',
    required: ['id', 'username', 'user_id', 'user_name'],
    properties: [
        new OA\Property(property: 'id', type: 'string', maxLength: 20, example: 'A1B2C3D4E5F6G7H8I9J0'),
        new OA\Property(property: 'username', type: 'string', example: 'jane', description: 'Alias of user_name.'),
        new OA\Property(property: 'user_id', type: 'string', maxLength: 20, example: 'A1B2C3D4E5F6G7H8I9J0'),
        new OA\Property(property: 'user_name', type: 'string', example: 'jane'),
        new OA\Property(property: 'group_id', type: 'string', nullable: true, example: 'perawat'),
        new OA\Property(property: 'login_status', type: 'string', example: '0'),
        new OA\Property(property: 'lock_status', type: 'string', example: '0'),
        new OA\Property(property: 'user_rule', type: 'string', nullable: true, example: '1111'),
        new OA\Property(property: 'last_login', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(
            property: 'roles',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Role'),
        ),
    ],
)]
final class UserSchema {}
