<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\AsesmenAwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InertiaAsesmenAwalController extends Controller
{
    public function __construct(
        private readonly AsesmenAwalService $asesmenAwalService,
    ) {}

    private function resolveUserId(Request $request): string
    {
        return trim((string) ($request->user()?->user_id ?? 'SYSTEM'));
    }

    private function resolveMedisId(Request $request): string
    {
        $validated = $request->validate([
            'medis_id' => ['required', 'string'],
        ]);

        return trim((string) $validated['medis_id']);
    }

    public function saveAll(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);

        $this->asesmenAwalService->saveAll(
            $pasien_id,
            $medisId,
            $request->all(),
            $this->resolveUserId($request),
        );

        return back()->with('success', 'Asesmen awal rawat jalan berhasil disimpan.');
    }

    public function saveResikoTinggi(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);
        $resikoTinggi = filter_var(
            $request->input('resiko_tinggi') ?? $request->input('resikoTinggi') ?? false,
            FILTER_VALIDATE_BOOLEAN,
        );

        $this->asesmenAwalService->saveResikoTinggi(
            $pasien_id,
            $medisId,
            $resikoTinggi,
            $this->resolveUserId($request),
        );

        return back()->with('success', 'Status risiko tinggi berhasil disimpan.');
    }

    public function saveTindakanMandiri(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);
        $tindakan = (string) (
            $request->input('tindakan_keperawatan_mandiri')
            ?? $request->input('tindakan_mandiri')
            ?? $request->input('tindakanKeperawatanMandiri')
            ?? ''
        );

        $this->asesmenAwalService->saveTindakanMandiri(
            $pasien_id,
            $medisId,
            $tindakan,
            $this->resolveUserId($request),
        );

        return back()->with('success', 'Tindakan keperawatan mandiri berhasil disimpan.');
    }

    public function addRekonsiliasiObat(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);
        $validated = $request->validate([
            'nama_obat' => ['required', 'string'],
        ]);

        $this->asesmenAwalService->addRekonsiliasiObat(
            $pasien_id,
            $medisId,
            array_merge($request->all(), ['nama_obat' => trim((string) $validated['nama_obat'])]),
            $this->resolveUserId($request),
        );

        return back()->with('success', 'Obat rekonsiliasi berhasil ditambahkan.');
    }

    public function deleteRekonsiliasiObat(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'medis_id' => ['required', 'string'],
            'id_obat' => ['required', 'integer'],
        ]);

        $deleted = $this->asesmenAwalService->deleteRekonsiliasiObat(
            $pasien_id,
            (string) $validated['medis_id'],
            (int) $validated['id_obat'],
            $this->resolveUserId($request),
        );

        if (! $deleted) {
            return back()->with('error', 'Data obat rekonsiliasi tidak ditemukan.');
        }

        return back()->with('success', 'Obat rekonsiliasi berhasil dihapus.');
    }

    public function storeDiagnosa(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);
        $validated = $request->validate([
            'diagnosa' => ['required', 'string'],
        ]);

        $input = $request->all();
        $input['diagnosa'] = trim((string) $validated['diagnosa']);
        $input['user_id'] = $this->resolveUserId($request);

        $result = $this->asesmenAwalService->addDiagnosa($pasien_id, $medisId, $input);

        if ($result['duplicate']) {
            return back()->with('error', 'Diagnosa keperawatan sudah ada untuk kunjungan ini.');
        }

        return back()->with('success', 'Diagnosa keperawatan berhasil ditambahkan.');
    }

    public function deleteDiagnosa(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'medis_id' => ['required', 'string'],
            'seq_no' => ['required', 'integer'],
        ]);

        $deleted = $this->asesmenAwalService->deleteDiagnosa(
            $pasien_id,
            (string) $validated['medis_id'],
            (int) $validated['seq_no'],
        );

        if (! $deleted) {
            return back()->with('error', 'Data diagnosa tidak ditemukan.');
        }

        return back()->with('success', 'Diagnosa keperawatan berhasil dihapus.');
    }

    public function storePengkajianKeperawatan(Request $request, string $pasien_id): RedirectResponse
    {
        $medisId = $this->resolveMedisId($request);

        $validated = $request->validate([
            'keluhan_utama' => ['nullable', 'string'],
            'riwayat_sekarang' => ['nullable', 'string'],
            'rpd_list' => ['nullable', 'array'],
            'rpk_list' => ['nullable', 'array'],
            'informasi_lain' => ['nullable', 'string'],
            'alergi' => ['nullable', 'string'],
            'metode_anamnesa' => ['nullable', 'string'],
            'sumber_anamnesa' => ['nullable', 'string'],
            'alat_bantu' => ['nullable', 'string'],
            'cacat_adl' => ['nullable', 'string'],
            'cacat_adl_keterangan' => ['nullable', 'string'],
            'vital_sign' => ['nullable', 'array'],
        ]);

        $payload = array_merge($request->all(), $validated);
        $payload['user_id'] = $this->resolveUserId($request);

        $this->asesmenAwalService->savePengkajianKeperawatan($pasien_id, $medisId, $payload);

        return back()->with('success', 'Pengkajian keperawatan berhasil disimpan.');
    }

    public function copyLatestDiagnosaForLaboratorium(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
        ]);

        $result = $this->asesmenAwalService->copyLatestDiagnosaForLaboratorium(
            (string) $pasien_id,
            (string) $validated['trx_id'],
            $this->resolveUserId($request),
        );

        if (! ($result['success'] ?? false)) {
            return back()->with('error', (string) ($result['message'] ?? 'Data Diagnosa tidak ada'));
        }

        return back()->with('success', 'Diagnosa terakhir berhasil disalin.');
    }
}
