<?php

namespace App\Http\Controllers;

use App\Http\Services\AsesmenAwal\AsesmenLanjutanService;
use Illuminate\Http\Request;

class AsesmenLanjutanController
{
    public function __construct(
        private AsesmenLanjutanService $asesmenLanjutanService
    ) {}

    public function show(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));

        $data = $this->asesmenLanjutanService->getDetail($pasienId, $medisId);

        if ($data['meta']['medisId'] === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medis_id tidak ditemukan dari Banner.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function store(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));
        $ctx = $this->asesmenLanjutanService->resolveBannerContext($pasienId, $medisId);

        if ($ctx['medisId'] === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->asesmenLanjutanService->save($ctx['pasienId'], $ctx['medisId'], $request->all(), $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Langkah pencegahan risiko jatuh berhasil disimpan.',
        ]);
    }
}