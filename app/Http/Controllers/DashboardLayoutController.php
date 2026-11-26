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

    public function menuListItems(Request $request): SuccessResponse
    {
        $formatter = $request->input('formatter', 'tree');
        $data = $this->dashboardLayoutServive->getMenuListItems($formatter);

        return SuccessResponse::make(
            data: $data,
            message: 'Get menu list items successful',
        );
    }
}
