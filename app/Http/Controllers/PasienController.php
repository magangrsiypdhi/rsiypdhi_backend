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
        $statusPeriksa = $request->status_periksa;
        $data = $this->pasienService->getPasienList($statusPeriksa);

        return SuccessResponse::make($data, "get pasien list successful");
    }

}
