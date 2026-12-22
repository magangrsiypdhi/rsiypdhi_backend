<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ErrorResponse',
    type: 'object',
    description: 'The error payload returned by every API endpoint.',
    required: ['ok', 'status_code', 'message', 'errors'],
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: false),
        new OA\Property(property: 'status_code', type: 'integer', example: 422),
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            description: 'Validation errors keyed by field. Empty for non-validation errors.',
            example: ['username' => ['The username field is required.']],
        ),
    ],
)]
final class ErrorResponseSchema {}
