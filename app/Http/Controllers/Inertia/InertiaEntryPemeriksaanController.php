<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InertiaEntryPemeriksaanController extends Controller
{
    private const DEFAULT_PERAWATAN = 'RJ';

    public function __construct(
        private readonly EntryPemeriksaanService $entryPemeriksaanService,
    ) {}

    private function resolveDoctorId(Request $request): string
    {
        $user = $request->user();
        $user?->loadMissing('dokter');

        return (string) ($user?->dr_id ?? $user?->dokter?->dr_id ?? $user?->user_id ?? '');
    }

    public function saveAnamnesa(Request $request, string $pasien_id): RedirectResponse
    {
        $trxId = (string) ($request->query('trx_id') ?? $request->input('trx_id') ?? '');
        if ($trxId === '') {
            return back()->with('error', 'Nomor transaksi (trx_id) tidak ditemukan.');
        }

        $validated = $request->validate([
            'keluhan_utama' => ['nullable', 'string'],
            'rps' => ['nullable', 'string'],
            'rpd' => ['nullable', 'string'],
            'rpk' => ['nullable', 'string'],
            'alergi' => ['nullable', 'string'],
            'informasi_lain' => ['nullable', 'string'],
            'kepala' => ['nullable', 'string'],
            'leher' => ['nullable', 'string'],
            'thorax' => ['nullable', 'string'],
            'cor' => ['nullable', 'string'],
            'pulmo' => ['nullable', 'string'],
            'abdomen' => ['nullable', 'string'],
            'ekstremitas' => ['nullable', 'string'],
            'status_lokalis' => ['nullable', 'string'],
            'pemeriksaan_lain' => ['nullable', 'string'],
            'status_mental' => ['nullable', 'string'],
        ]);

        $this->entryPemeriksaanService->saveAnamnesa(
            $trxId,
            $this->resolveDoctorId($request),
            $pasien_id,
            $validated,
        );

        return back()->with('success', 'Berhasil menyimpan anamnesa.');
    }

    public function saveVitalSign(Request $request, string $pasien_id): RedirectResponse
    {
        $trxId = (string) ($request->query('trx_id') ?? $request->input('trx_id') ?? '');
        if ($trxId === '') {
            return back()->with('error', 'Nomor transaksi (trx_id) tidak ditemukan.');
        }

        $validated = $request->validate([
            'tensi' => ['nullable', 'string'],
            'suhu' => ['nullable', 'string'],
            'nadi' => ['nullable', 'string'],
            'resp' => ['nullable', 'string'],
            'ku' => ['nullable', 'string'],
            'bb' => ['nullable', 'string'],
            'tb' => ['nullable', 'string'],
            'nyeri' => ['nullable', 'string'],
            'lk' => ['nullable', 'string'],
            'kesadaran' => ['nullable', 'string'],
            'saturasi' => ['nullable', 'string'],
        ]);

        $this->entryPemeriksaanService->saveVitalSign($trxId, $this->resolveDoctorId($request), $validated);

        return back()->with('success', 'Berhasil menyimpan vital sign.');
    }

    public function saveMasalahMedis(Request $request, string $pasien_id): RedirectResponse
    {
        $trxId = (string) ($request->query('trx_id') ?? $request->input('trx_id') ?? '');
        if ($trxId === '') {
            return back()->with('error', 'Nomor transaksi (trx_id) tidak ditemukan.');
        }

        $validated = $request->validate([
            'id' => ['nullable', 'integer'],
            'nama_masalah' => ['required', 'string'],
            'sasaran' => ['nullable', 'string'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->saveMasalahMedis($trxId, $drId, $userId, [
            'id' => $validated['id'] ?? null,
            'nama_masalah' => (string) $validated['nama_masalah'],
            'sasaran' => $validated['sasaran'] ?? null,
        ]);

        return back()->with('success', 'Berhasil menambahkan permasalahan medis.');
    }

    public function deleteMasalahMedis(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
        ]);

        $this->entryPemeriksaanService->deleteMasalahMedis((string) $validated['trx_id'], (int) $validated['id']);

        return back()->with('success', 'Berhasil menghapus permasalahan medis.');
    }

    public function saveDiagnosa(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'pasien_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
            'kode_icd10' => ['nullable', 'string'],
            'diagnosa' => ['required', 'string'],
            'jenis' => ['nullable', 'string', 'in:primer,sekunder,banding,p,s,dd,d,1,0,2'],
            'ps' => ['nullable', 'integer', 'in:0,1,2'],
            'status_kasus' => ['nullable', 'integer', 'in:0,1'],
            'note' => ['nullable', 'string'],
            'dt_diagnosa' => ['nullable', 'string'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->saveDiagnosa(
            trxId: (string) $validated['trx_id'],
            pasienId: (string) ($validated['pasien_id'] ?? $pasien_id),
            drId: $drId,
            userId: $userId,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return back()->with('success', 'Berhasil menambahkan diagnosa.');
    }

    public function updateStatusKasus(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'status_kasus' => ['required', 'integer', 'in:0,1'],
        ]);

        $this->entryPemeriksaanService->updateStatusKasus((string) $validated['trx_id'], (int) $validated['status_kasus']);

        return back()->with('success', 'Status kasus diperbarui.');
    }

    public function deleteDiagnosa(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'diagnosa' => ['required', 'string'],
            'seq_no' => ['nullable', 'integer'],
        ]);

        $this->entryPemeriksaanService->deleteDiagnosa(
            (string) $validated['trx_id'],
            (string) $validated['diagnosa'],
            isset($validated['seq_no']) ? (int) $validated['seq_no'] : null,
        );

        return back()->with('success', 'Berhasil menghapus diagnosa.');
    }

    public function saveProsedur(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'kode_icd9' => ['nullable', 'string'],
            'nama' => ['required', 'string'],
        ]);

        $this->entryPemeriksaanService->saveProsedur(
            trxId: (string) $validated['trx_id'],
            drId: $this->resolveDoctorId($request),
            payload: $validated,
        );

        return back()->with('success', 'Berhasil menambahkan prosedur.');
    }

    public function deleteProsedur(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
            'nama' => ['nullable', 'string'],
        ]);

        $this->entryPemeriksaanService->deleteProsedur(
            trxId: (string) $validated['trx_id'],
            id: (int) $validated['id'],
            nama: $validated['nama'] ?? null,
        );

        return back()->with('success', 'Berhasil menghapus prosedur.');
    }

    public function saveResepItem(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'id' => ['nullable', 'integer'],
            'kode_obat' => ['required', 'string'],
            'nama_obat' => ['required', 'string'],
            'jumlah' => ['nullable', 'string'],
            'aturan_pakai' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'poli_id' => ['nullable', 'string'],
            'nama_poli' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->saveResepItem(
            trxId: (string) $validated['trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
            poliId: (string) ($validated['poli_id'] ?? ''),
            namaPoli: (string) ($validated['nama_poli'] ?? ''),
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return back()->with('success', 'Berhasil menyimpan item resep.');
    }

    public function deleteResepItem(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->deleteResepItem(
            trxId: (string) $validated['trx_id'],
            id: (int) $validated['id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
        );

        return back()->with('success', 'Berhasil menghapus item resep.');
    }

    public function deleteAllResep(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->deleteAllResep(
            trxId: (string) $validated['trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
        );

        return back()->with('success', 'Berhasil mengosongkan resep.');
    }

    public function copyResep(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'poli_id' => ['nullable', 'string'],
            'nama_poli' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->copyResep(
            sourceTrxId: (string) $validated['source_trx_id'],
            targetTrxId: (string) $validated['target_trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
            poliId: (string) ($validated['poli_id'] ?? ''),
            namaPoli: (string) ($validated['nama_poli'] ?? ''),
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
        );

        return back()->with('success', 'Berhasil menyalin resep.');
    }

    public function saveTindakan(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'kode_tindakan' => ['required', 'string'],
            'mode' => ['nullable', 'string', 'in:Reguler,Cito,reguler,cito,0,1'],
            'keterangan' => ['nullable', 'string'],
            'harga' => ['nullable', 'numeric'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);

        $this->entryPemeriksaanService->saveTindakan(
            trxId: (string) $validated['trx_id'],
            drId: $drId,
            userId: $userId,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return back()->with('success', 'Berhasil menambahkan tindakan.');
    }

    public function deleteTindakan(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'trx_id' => ['required', 'string'],
            'kode_tindakan' => ['required', 'string'],
            'seq_no' => ['nullable', 'integer'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ]);

        $this->entryPemeriksaanService->deleteTindakan(
            trxId: (string) $validated['trx_id'],
            tindakanId: (string) $validated['kode_tindakan'],
            seqNo: isset($validated['seq_no']) ? (int) $validated['seq_no'] : null,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
        );

        return back()->with('success', 'Berhasil menghapus tindakan.');
    }

    public function submitPemeriksaan(Request $request, string $pasien_id): RedirectResponse
    {
        $trxId = (string) ($request->query('trx_id') ?? $request->input('trx_id') ?? '');
        if ($trxId === '') {
            return back()->with('error', 'Nomor transaksi (trx_id) tidak ditemukan.');
        }

        $validated = $request->validate([
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
            'rps' => ['required', 'string', 'min:10'],
        ], [
            'rps.required' => 'Deskripsi Riwayat Penyakit Sekarang (RPS) mohon diisi.',
            'rps.min' => 'Deskripsi Riwayat Penyakit Sekarang (RPS) mohon lebih detail (minimal 10 karakter).',
        ]);

        $drId = $this->resolveDoctorId($request);
        $userId = (string) ($request->user()?->user_id ?? $drId);
        $namaDokter = (string) ($request->user()?->dokter?->name ?? $request->user()?->user_name ?? '');

        $payload = $request->all();
        $payload['nama_dokter'] = $payload['nama_dokter'] ?? $namaDokter;

        $this->entryPemeriksaanService->submitPemeriksaan(
            trxId: $trxId,
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $payload,
        );

        return back()->with('success', 'Data pemeriksaan berhasil disimpan.');
    }
}
