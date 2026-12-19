<?php

namespace App\Http\Controllers;

use App\Http\Services\AsesmenAwal\RisikoJatuhGiziService;
use Illuminate\Http\Request;

class RisikoJatuhGiziController
{
    public function __construct(
        private RisikoJatuhGiziService $risikoJatuhGiziService
    ) {}

    public function show(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medis_id wajib dikirim dari Banner.',
            ], 422);
        }

        $data = $this->risikoJatuhGiziService->getDetail($pasienId, $medisId);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function store(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->risikoJatuhGiziService->save($pasienId, $medisId, $request->all(), $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Data risiko jatuh, gizi, nyeri, dan edukasi berhasil disimpan.',
        ]);
    }
}