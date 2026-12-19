<?php

namespace App\Http\Controllers;

use App\Http\Services\AsesmenAwal\AsesmenKeperawatanService;
use Illuminate\Http\Request;

class AsesmenKeperawatanController
{
    public function __construct(
        private AsesmenKeperawatanService $asesmenKeperawatanService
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

        $data = $this->asesmenKeperawatanService->getDetail($pasienId, $medisId);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function saveAll(Request $request, string $pasienId)
    {
        $validated = $request->validate([
            'medisId' => ['required', 'string'],
        ]);
        $medisId = trim($validated['medisId']);

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->USER_ID ?? $request->user()?->id ?? 'SYSTEM'));
        $this->asesmenKeperawatanService->saveAll($pasienId, $medisId, $request->all(), $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Asesmen awal rawat jalan berhasil disimpan.',
        ]);
    }

    public function saveResikoTinggi(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $resikoTinggi = filter_var($request->input('resikoTinggi') ?? false, FILTER_VALIDATE_BOOLEAN);
        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->asesmenKeperawatanService->saveResikoTinggi($pasienId, $medisId, $resikoTinggi, $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Status risiko tinggi berhasil disimpan.',
        ]);
    }

    public function searchMasterObat(Request $request)
    {
        $keyword = trim((string) ($request->query('q') ?? $request->query('keyword') ?? ''));
        $items = $this->asesmenKeperawatanService->searchMasterObat($keyword);

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ]);
    }

    public function addRekonsiliasiObat(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));
        $namaObat = trim((string) $request->input('namaObat', ''));

        if ($medisId === '' || $namaObat === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medisId dan namaObat wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->asesmenKeperawatanService->addRekonsiliasiObat($pasienId, $medisId, $request->all(), $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Obat rekonsiliasi berhasil ditambahkan.',
        ]);
    }

    public function deleteRekonsiliasiObat(Request $request, string $pasienId, int $idObat)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? $request->input('medisId') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medis_id wajib diisi.',
            ], 422);
        }

        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $deleted = $this->asesmenKeperawatanService->deleteRekonsiliasiObat($pasienId, $medisId, $idObat, $userId);

        if (! $deleted) {
            return response()->json([
                'ok' => false,
                'message' => 'Data obat rekonsiliasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Obat rekonsiliasi berhasil dihapus.',
        ]);
    }

    public function masterDiagnosa(Request $request)
    {
        $keyword = (string) ($request->query('q') ?? $request->query('keyword') ?? '');
        $items = $this->asesmenKeperawatanService->searchMasterDiagnosa($keyword);

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ]);
    }

    public function saveTindakanMandiri(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ID transaksi medis (medisId) wajib diisi.',
            ], 422);
        }

        $tindakan = (string) $request->input('tindakanKeperawatanMandiri', '');
        $userId = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $this->asesmenKeperawatanService->saveTindakanMandiri($pasienId, $medisId, $tindakan, $userId);

        return response()->json([
            'status' => 'success',
            'message' => 'Tindakan keperawatan mandiri berhasil disimpan.',
        ]);
    }

    public function storeDiagnosa(Request $request, string $pasienId)
    {
        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));
        $diagnosa = trim((string) $request->input('diagnosa', ''));

        if ($medisId === '' || $diagnosa === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medisId dan diagnosa wajib diisi.',
            ], 422);
        }

        $input = $request->all();
        $input['userId'] = trim((string) ($request->input('userId') ?? $request->user()?->id ?? 'SYSTEM'));

        $result = $this->asesmenKeperawatanService->addDiagnosa($pasienId, $medisId, $input);

        if ($result['duplicate']) {
            return response()->json([
                'ok' => false,
                'message' => 'Diagnosa keperawatan sudah ada untuk kunjungan ini.',
            ], 409);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Diagnosa keperawatan berhasil ditambahkan.',
            'data' => [
                'seqNo' => $result['seqNo'],
                'hdIntervensiSuggestions' => $result['hdIntervensiSuggestions'],
            ],
        ]);
    }

    public function deleteDiagnosa(Request $request, string $pasienId, int $seqNo)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? $request->input('medisId') ?? ''));

        if ($medisId === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter medis_id wajib diisi.',
            ], 422);
        }

        $deleted = $this->asesmenKeperawatanService->deleteDiagnosa($pasienId, $medisId, $seqNo);

        if (! $deleted) {
            return response()->json([
                'ok' => false,
                'message' => 'Data diagnosa tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Diagnosa keperawatan berhasil dihapus.',
        ]);
    }
}