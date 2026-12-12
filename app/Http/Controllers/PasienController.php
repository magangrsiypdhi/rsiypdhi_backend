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
        $page = $request->page;
        $perPage = $request->per_page;

        $data = $this->pasienService->getPasienList([
            'statusPeriksa' => $statusPeriksa,
            'page' => $page,
            'per_page' => $perPage
        ]);

        return SuccessResponse::make($data, "get pasien list successful");
    }

}
