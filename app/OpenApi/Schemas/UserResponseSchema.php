<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UserResponse',
    type: 'object',
    description: 'Success envelope whose data is a user with group-derived roles.',
    required: ['ok', 'status_code', 'message', 'data'],
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: true),
        new OA\Property(property: 'status_code', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Logged in successfully.'),
        new OA\Property(property: 'data', ref: '#/components/schemas/User'),
        new OA\Property(property: 'meta', type: 'object', example: []),
    ],
)]
final class UserResponseSchema {}
