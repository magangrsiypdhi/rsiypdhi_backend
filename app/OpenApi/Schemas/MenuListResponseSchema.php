<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MenuListResponse',
    type: 'object',
    description: 'Success envelope for the dashboard menu list.',
    required: ['ok', 'status_code', 'message', 'data'],
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: true),
        new OA\Property(property: 'status_code', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Get menu list items successful'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/MenuItem'),
        ),
        new OA\Property(property: 'meta', type: 'object', example: []),
    ],
)]
final class MenuListResponseSchema {}
