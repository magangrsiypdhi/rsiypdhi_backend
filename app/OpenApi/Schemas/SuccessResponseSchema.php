<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SuccessResponse',
    type: 'object',
    description: 'The success payload returned by every API endpoint. The shape of `data` depends on the endpoint.',
    required: ['ok', 'status_code', 'message'],
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: true),
        new OA\Property(property: 'status_code', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Success.'),
        new OA\Property(
            property: 'data',
            nullable: true,
            description: 'Endpoint-specific payload.',
        ),
        new OA\Property(
            property: 'meta',
            type: 'object',
            description: 'Endpoint-specific metadata. An empty object when unused.',
        ),
    ],
)]
final class SuccessResponseSchema {}
