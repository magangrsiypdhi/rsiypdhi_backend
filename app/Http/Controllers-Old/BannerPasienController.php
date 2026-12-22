<?php

namespace App\Http\Controllers;

use App\Http\Services\BannerPasienService;
use Illuminate\Http\Request;

class BannerPasienController
{
    public function __construct(
        private BannerPasienService $bannerPasienService
    ) {}

    public function show(Request $request, string $pasienId)
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('medisId') ?? '');
        $payload = $this->bannerPasienService->getBannerData($pasienId, $medisId);

        if (! $payload) {
            return response()->json([
                'ok' => false,
                'message' => 'Data pasien tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $payload,
        ]);
    }
}
