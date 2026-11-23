<?php

namespace App\OpenApi\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(
    component: 'ErrorResponse',
    type: 'object',
    description: 'The error payload returned by every API endpoint.',
    required: ['ok', 'status_code', 'message', 'errors'],
    properties: [
        'ok' => new OA\Schema(type: 'boolean', example: false),
        'status_code' => new OA\Schema(type: 'integer', example: 422),
        'message' => new OA\Schema(type: 'string', example: 'The given data was invalid.'),
        'errors' => new OA\Schema(
            type: 'object',
            description: 'Validation errors keyed by field. Empty for non-validation errors.',
            example: ['username' => ['The username field is required.']],
        ),
    ],
)]
final class ErrorResponseSchema {}
