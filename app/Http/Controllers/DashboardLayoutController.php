<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Models\RsMenu;
use Illuminate\Http\Request;

class DashboardLayoutController
{
    public function menuListItems(Request $request): SuccessResponse
    {
        $menuList = RsMenu::query()->get(["*"]);
        return SuccessResponse::make(
            data: $menuList,
            message: "Get menu list items successful",
        );
    }
}
