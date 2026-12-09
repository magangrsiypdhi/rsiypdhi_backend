<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\PasienService;
use Illuminate\Http\Request;

class PasienController
{
    public function __construct(
        private readonly PasienService $pasienService,
    ) {}

    public function getPasienList(Request $request)
    {
        $filter_by = $request->by;
        $data = $this->pasienService->getPasienList($filter_by);

        return SuccessResponse::make($data, "get pasien list successful");
    }

}
