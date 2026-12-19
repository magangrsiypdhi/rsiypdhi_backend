<?php

namespace App\Http\Controllers;

use App\Http\Services\AsesmenAwal\PengkajianKeperawatanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengkajianKeperawatanController
{
    public function __construct(
        private PengkajianKeperawatanService $pengkajianService
    ) {}

    public function show(Request $request, string $pasienId): JsonResponse
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter medis_id wajib dikirim dari Banner.',
            ], 422);
        }

        $data = $this->pengkajianService->getDetail($pasienId, $medisId);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function latest(Request $request, string $pasienId): JsonResponse
    {
        $drId = trim((string) ($request->query('dr_id') ?? $request->query('drId') ?? ''));
        $excludeMedisId = trim((string) ($request->query('exclude_medis_id') ?? $request->query('medis_id') ?? ''));

        if ($drId === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter dr_id wajib diisi.',
            ], 422);
        }

        $data = $this->pengkajianService->getLatestRiwayat($pasienId, $drId, $excludeMedisId);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function history(Request $request, string $pasienId): JsonResponse
    {
        $cursor = (string) $request->query('cursor', '');
        $limit = (int) $request->query('limit', 15);

        $result = $this->pengkajianService->getHistory($pasienId, $cursor, $limit);

        return response()->json([
            'status' => 'success',
            'data' => $result['data'],
            'next_cursor' => $result['next_cursor'],
            'has_more' => $result['has_more'],
        ]);
    }

    public function store(Request $request, string $pasienId): JsonResponse
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $validated = $request->validate([
            'keluhanUtama' => ['nullable', 'string'],
            'riwayatSekarang' => ['nullable', 'string'],
            'rpdList' => ['nullable', 'array'],
            'rpkList' => ['nullable', 'array'],
            'informasiLain' => ['nullable', 'string'],
            'alergi' => ['nullable', 'string'],
            'metodeAnamnesa' => ['nullable', 'string'],
            'sumberAnamnesa' => ['nullable', 'string'],
            'alatBantu' => ['nullable', 'string'],
            'cacatAdl' => ['nullable', 'string'],
            'cacatAdlKeterangan' => ['nullable', 'string'],
            'vitalSign' => ['nullable', 'array'],
            'userId' => ['nullable', 'string'],
        ]);

        $payload = array_merge($request->all(), $validated);
        $payload['userId'] = trim((string) ($payload['userId'] ?? $request->user()?->USER_ID ?? $request->user()?->id ?? ''));

        $this->pengkajianService->save($pasienId, $medisId, $payload);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengkajian keperawatan berhasil disimpan.',
        ]);
    }
}