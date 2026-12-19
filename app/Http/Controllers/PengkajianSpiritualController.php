<?php

namespace App\Http\Controllers;

use App\Http\Services\AsesmenAwal\PengkajianSpiritualService;
use Illuminate\Http\Request;

class PengkajianSpiritualController
{
    public function __construct(
        private PengkajianSpiritualService $pengkajianSpiritualService
    ) {}

    public function show(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));

        $data = $this->pengkajianSpiritualService->getDetail($pasienId, $medisId);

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
        $ctx = $this->pengkajianSpiritualService->resolveBannerContext($pasienId, $medisId);

        if ($ctx['medisId'] === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->pengkajianSpiritualService->save($ctx['pasienId'], $ctx['medisId'], $request->all(), $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengkajian spiritual berhasil disimpan.',
        ]);
    }
}