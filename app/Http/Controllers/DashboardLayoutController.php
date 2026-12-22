<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\DashboardLayoutService;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DashboardLayoutController
{
    public function __construct(
        private readonly DashboardLayoutService $dashboardLayoutServive
    ) {}

    #[OA\Get(
        path: '/api/dashboard/layout/menu_items',
        operationId: 'dashboardLayoutMenuItems',
        tags: ['Dashboard'],
        summary: 'Get dashboard menu items for the current user',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'formatter',
                in: 'query',
                required: false,
                description: 'Menu output format (e.g. `tree`).',
                schema: new OA\Schema(type: 'string', default: 'tree'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Get menu list items successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'Get menu list items successful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object'), description: 'Menu items'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getMenuListItems(Request $request): SuccessResponse
    {
        $formatter = $request->input('formatter', 'tree');

        $currentUser = $request->attributes->get('getCurrentUser');
        $data = $this->dashboardLayoutServive->getMenuListItems($currentUser, $formatter);

        return SuccessResponse::make(
            data: $data,
            message: 'Get menu list items successful',
        );
    }
}
