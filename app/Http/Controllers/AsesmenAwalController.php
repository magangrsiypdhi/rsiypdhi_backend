<?php

namespace App\Http\Controllers;

use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Http\Services\AsesmenAwalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AsesmenAwalController
{
    public function __construct(
        private readonly AsesmenAwalService $asesmenAwalService,
    ) {}

    private function resolveUserId(Request $request): string
    {
        $currentUser = $request->attributes->get('getCurrentUser');

        return trim((string) (
            $request->input('user_id')
            ?? data_get($currentUser, 'user_id')
            ?? data_get($currentUser, 'USER_ID')
            ?? data_get($currentUser, 'id')
            ?? 'SYSTEM'
        ));
    }

    /**
     * Normalize medisId / medis_id body keys into a single validated value.
     *
     * @return array{medisId: string, userId: string}
     */
    private function validateMedisIdBody(Request $request): array
    {
        $input = $request->all();
        $input['medis_id'] = trim((string) ($request->input('medis_id') ?? ''));

        $validated = Validator::make($input, [
            'medis_id' => ['required', 'string'],
        ])->validate();

        return [
            'medis_id' => (string) $validated['medis_id'],
            'user_id' => $this->resolveUserId($request),
        ];
    }

    // ASESMEN KEPERAWATAN

    public function showKeperawatan(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['required', 'string'],
        ])->validate();

        $data = $this->asesmenAwalService->getDetailKeperawatan(
            (string) $pasien_id,
            (string) $validated['medis_id'],
        );

        return SuccessResponse::make($data, 'get asesmen keperawatan successful');
    }

    public function saveAll(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $this->asesmenAwalService->saveAll(
            (string) $pasien_id,
            $context['medis_id'],
            $request->all(),
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Asesmen awal rawat jalan berhasil disimpan.');
    }

    public function saveResikoTinggi(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $resikoTinggi = filter_var($request->input('resiko_tinggi') ?? false, FILTER_VALIDATE_BOOLEAN);

        $this->asesmenAwalService->saveResikoTinggi(
            (string) $pasien_id,
            $context['medis_id'],
            $resikoTinggi,
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Status risiko tinggi berhasil disimpan.');
    }

    public function saveTindakanMandiri(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $tindakan = (string) $request->input('tindakan_keperawatan_mandiri', '');

        $this->asesmenAwalService->saveTindakanMandiri(
            (string) $pasien_id,
            $context['medis_id'],
            $tindakan,
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Tindakan keperawatan mandiri berhasil disimpan.');
    }

    public function searchMasterObat(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
            'keyword' => ['nullable', 'string'],
        ])->validate();

        $keyword = trim((string) ($validated['q'] ?? $validated['keyword'] ?? ''));
        $items = $this->asesmenAwalService->searchMasterObat($keyword);

        return SuccessResponse::make($items, 'search master obat successful');
    }

    public function addRekonsiliasiObat(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $input = $request->all();
        $input['nama_obat'] = trim((string) $request->input('nama_obat', ''));

        $validated = Validator::make($input, [
            'nama_obat' => ['required', 'string'],
        ])->validate();

        $this->asesmenAwalService->addRekonsiliasiObat(
            (string) $pasien_id,
            $context['medis_id'],
            array_merge($input, ['nama_obat' => (string) $validated['nama_obat']]),
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Obat rekonsiliasi berhasil ditambahkan.');
    }

    public function deleteRekonsiliasiObat(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'medis_id' => ['required', 'string'],
            'id_obat' => ['required', 'integer'],
        ])->validate();

        $deleted = $this->asesmenAwalService->deleteRekonsiliasiObat(
            (string) $pasien_id,
            (string) $validated['medis_id'],
            (int) $validated['id_obat'],
            $this->resolveUserId($request),
        );

        if (! $deleted) {
            return ErrorResponse::make(404, 'Data obat rekonsiliasi tidak ditemukan.');
        }

        return SuccessResponse::make(null, 'Obat rekonsiliasi berhasil dihapus.');
    }

    public function searchMasterDiagnosa(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
            'keyword' => ['nullable', 'string'],
        ])->validate();

        $keyword = (string) ($validated['q'] ?? $validated['keyword'] ?? '');
        $items = $this->asesmenAwalService->searchMasterDiagnosa($keyword);

        return SuccessResponse::make($items, 'search master diagnosa successful');
    }

    public function storeDiagnosa(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $input = $request->all();
        $input['diagnosa'] = trim((string) $request->input('diagnosa', ''));

        $validated = Validator::make($input, [
            'diagnosa' => ['required', 'string'],
        ])->validate();

        $input['diagnosa'] = (string) $validated['diagnosa'];
        $input['user_id'] = $context['user_id'];

        $result = $this->asesmenAwalService->addDiagnosa(
            (string) $pasien_id,
            $context['medis_id'],
            $input,
        );

        if ($result['duplicate']) {
            return ErrorResponse::make(409, 'Diagnosa keperawatan sudah ada untuk kunjungan ini.');
        }

        return SuccessResponse::make([
            'seq_no' => $result['seq_no'],
            'hd_intervensi_suggestions' => $result['hd_intervensi_suggestions'],
        ], 'Diagnosa keperawatan berhasil ditambahkan.');
    }

    public function deleteDiagnosa(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'medis_id' => ['required', 'string'],
            'seq_no' => ['required', 'integer'],
        ])->validate();

        $deleted = $this->asesmenAwalService->deleteDiagnosa(
            (string) $pasien_id,
            (string) $validated['medis_id'],
            (int) $validated['seq_no'],
        );

        if (! $deleted) {
            return ErrorResponse::make(404, 'Data diagnosa tidak ditemukan.');
        }

        return SuccessResponse::make(null, 'Diagnosa keperawatan berhasil dihapus.');
    }

    // ASESMEN PSIKOSOSIAL

    public function showPsikososial(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['required', 'string'],
        ])->validate();

        $data = $this->asesmenAwalService->getDetailPsikososial(
            (string) $pasien_id,
            (string) $validated['medis_id'],
        );

        return SuccessResponse::make($data, 'get asesmen psikososial successful');
    }

    public function storePsikososial(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $this->asesmenAwalService->savePsikososial(
            (string) $pasien_id,
            $context['medis_id'],
            $request->all(),
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Asesmen psikologis, status psikososial, dan status ekonomi berhasil disimpan.');
    }

    // ASESMEN LANJUTAN (PENCEGAHAN RISIKO JATUH)

    public function showLanjutan(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? ''));

        $data = $this->asesmenAwalService->getDetailLanjutan((string) $pasien_id, $medisId);

        if ($data['meta']['medis_id'] === '') {
            return ErrorResponse::make(422, 'Parameter medis_id tidak ditemukan dari Banner.');
        }

        return SuccessResponse::make($data, 'get asesmen lanjutan successful');
    }

    public function storeLanjutan(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->input('medis_id') ?? ''));
        $ctx = $this->asesmenAwalService->resolveBannerContext((string) $pasien_id, $medisId);

        if ($ctx['medis_id'] === '') {
            return ErrorResponse::make(422, 'ID transaksi medis (medisId) wajib diisi.');
        }

        $this->asesmenAwalService->saveLanjutan(
            $ctx['pasien_id'],
            $ctx['medis_id'],
            $request->all(),
            $this->resolveUserId($request),
        );

        return SuccessResponse::make(null, 'Langkah pencegahan risiko jatuh berhasil disimpan.');
    }

    // RISIKO JATUH & SKRINING GIZI

    public function showRisikoJatuhGizi(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['required', 'string'],
        ])->validate();

        $data = $this->asesmenAwalService->getDetailRisikoJatuhGizi(
            (string) $pasien_id,
            (string) $validated['medis_id'],
        );

        return SuccessResponse::make($data, 'get risiko jatuh gizi successful');
    }

    public function storeRisikoJatuhGizi(Request $request, string $pasien_id)
    {
        $context = $this->validateMedisIdBody($request);

        $this->asesmenAwalService->saveRisikoJatuhGizi(
            (string) $pasien_id,
            $context['medis_id'],
            $request->all(),
            $context['user_id'],
        );

        return SuccessResponse::make(null, 'Data risiko jatuh, gizi, nyeri, dan edukasi berhasil disimpan.');
    }

    // PENGKAJIAN KEPERAWATAN

    public function showPengkajianKeperawatan(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['required', 'string'],
        ])->validate();

        $data = $this->asesmenAwalService->getDetailPengkajianKeperawatan(
            (string) $pasien_id,
            (string) $validated['medis_id'],
        );

        return SuccessResponse::make($data, 'get pengkajian keperawatan successful');
    }

    public function latestPengkajianKeperawatan(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'dr_id' => ['required', 'string'],
            'exclude_medis_id' => ['nullable', 'string'],
        ])->validate();

        $data = $this->asesmenAwalService->getLatestRiwayat(
            (string) $pasien_id,
            (string) $validated['dr_id'],
            (string) ($validated['exclude_medis_id'] ?? ''),
        );

        return SuccessResponse::make($data, 'get latest riwayat successful');
    }

    public function historyPengkajianKeperawatan(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'cursor' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ])->validate();

        $result = $this->asesmenAwalService->getHistory(
            (string) $pasien_id,
            (string) ($validated['cursor'] ?? ''),
            (int) ($validated['limit'] ?? 15),
        );

        return SuccessResponse::make($result['data'], 'get history successful', 200, [
            'next_cursor' => $result['next_cursor'],
            'has_more' => $result['has_more'],
        ]);
    }

    public function storePengkajianKeperawatan(Request $request, string $pasien_id)
    {
        $input = $request->all();
        $input['medis_id'] = trim((string) ($request->input('medis_id') ?? ''));

        $validated = Validator::make($input, [
            'medis_id' => ['required', 'string'],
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
            'user_id' => ['nullable', 'string'],
        ])->validate();

        $payload = array_merge($input, $validated);
        $payload['user_id'] = $this->resolveUserId($request);

        $this->asesmenAwalService->savePengkajianKeperawatan(
            (string) $pasien_id,
            (string) $validated['medis_id'],
            $payload,
        );

        return SuccessResponse::make(null, 'Pengkajian keperawatan berhasil disimpan.');
    }

    // PENGKAJIAN SPIRITUAL

    public function showSpiritual(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? ''));

        $data = $this->asesmenAwalService->getDetailSpiritual((string) $pasien_id, $medisId);

        if ($data['meta']['medis_id'] === '') {
            return ErrorResponse::make(422, 'Parameter medis_id tidak ditemukan dari Banner.');
        }

        return SuccessResponse::make($data, 'get pengkajian spiritual successful');
    }

    public function storeSpiritual(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->input('medis_id') ?? ''));
        $ctx = $this->asesmenAwalService->resolveBannerContext((string) $pasien_id, $medisId);

        if ($ctx['medis_id'] === '') {
            return ErrorResponse::make(422, 'ID transaksi medis (medisId) wajib diisi.');
        }

        $this->asesmenAwalService->saveSpiritual(
            $ctx['pasien_id'],
            $ctx['medis_id'],
            $request->all(),
            $this->resolveUserId($request),
        );

        return SuccessResponse::make(null, 'Pengkajian spiritual berhasil disimpan.');
    }
}
