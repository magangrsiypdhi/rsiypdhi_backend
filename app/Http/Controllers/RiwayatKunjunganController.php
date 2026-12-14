<?php

namespace App\Http\Controllers\Api;


use App\Services\RiwayatKunjunganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatKunjunganController
{
    public function __construct(
        private readonly RiwayatKunjunganService $service
    ) {}

    /**
     * GET /api/pasien/{pasienId}/riwayat-kunjungan?dr_id=DOK01
     * Mengambil daftar riwayat kunjungan (output sesuai interface Visit di frontend)
     */
    public function index(Request $request, string $pasienId): JsonResponse
    {
        $drId = (string) $request->query('dr_id', '');

        $visits = $this->service->getDaftarKunjungan($pasienId, $drId);

        return response()->json([
            'data' => $visits,
        ]);
    }

    /**
     * GET /api/pasien/{pasienId}/riwayat-kunjungan/{trxId}?type=RJ&dr_id=DOK01
     * Mengambil detail medis per kunjungan saat Collapsible dibuka
     */
    public function show(Request $request, string $pasienId, string $trxId): JsonResponse
    {
        $rawat = strtoupper((string) $request->query('type', 'RJ'));
        $drId  = (string) $request->query('dr_id', '');

        $detail = $this->service->getDetailKunjungan($pasienId, $trxId, $rawat, $drId);

        return response()->json([
            'data' => $detail,
        ]);
    }

    /**
     * GET /api/pasien/{pasienId}/riwayat-kunjungan/{trxId}/resume-inap
     * Mengambil data modal Resume Medis Rawat Inap (RenderDialogDocument)
     */
    public function resumeInap(string $pasienId, string $trxId): JsonResponse
    {
        $resume = $this->service->getResumeMedisInap($pasienId, $trxId);

        return response()->json([
            'data' => $resume,
        ]);
    }
}