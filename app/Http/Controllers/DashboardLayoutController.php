<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\DashboardLayoutService;
use Illuminate\Http\Request;

class DashboardLayoutController
{
    public function __construct(
        private readonly DashboardLayoutService $dashboardLayoutServive
    ) {}

    public function getMenuListItems(Request $request): SuccessResponse
    {
        $formatter = $request->input('formatter', 'tree');

        $currentUser = $request->attributes->get('currentUser');
        $data = $this->dashboardLayoutServive->getMenuListItems($currentUser, $formatter);

        return SuccessResponse::make(
            data: $data,
            message: 'Get menu list items successful',
        );
    }
}
