<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    description: 'Pagination metadata returned by list endpoints.',
    required: ['total', 'page', 'per_page', 'last_page'],
    properties: [
        new OA\Property(property: 'total', type: 'integer', example: 12),
        new OA\Property(property: 'page', type: 'integer', example: 1),
        new OA\Property(property: 'per_page', type: 'integer', example: 10),
        new OA\Property(property: 'last_page', type: 'integer', example: 2),
    ],
)]
final class PaginationMetaSchema {}
