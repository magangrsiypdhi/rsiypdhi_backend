<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EntryPemeriksaanController
{
    private const DEFAULT_LIST_RIWAYAT_SUBYEAR = '5';

    private const DEFAULT_PERAWATAN = 'RJ';

    public function __construct(
        private readonly EntryPemeriksaanService $entryPemeriksaanService,
    ) {}

    // ANAMNESA
    public function getAnamnesa(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'list_riwayat_subyear' => ['nullable', 'string'],
            'with_list_riwayat' => ['nullable', 'string'],
        ])->validate();

        $anamnesa = $this->entryPemeriksaanService->getAnamnesa(
            (string) $validated['trx_id'],
            (string) $pasien_id,
        );

        $listRiwayatAnamnesa = $this->entryPemeriksaanService->getListRiwayatAnamnesa(
            (string) $pasien_id,
            (string) ($validated['list_riwayat_subyear'] ?? self::DEFAULT_LIST_RIWAYAT_SUBYEAR)
        );

        return SuccessResponse::make([
            'anamnesa_data' => $anamnesa,
            'list_riwayat_anamnesa' => $listRiwayatAnamnesa['data'],
        ], 'get anamnesa successful');
    }

    public function saveAnamnesa(Request $request, string $pasien_id)
    {
        $validatedQuery = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $validated = Validator::make($request->all(), [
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
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');

        $drId = (string) (
            data_get($currentUser, 'dr_id')
            ?? data_get($currentUser, 'dokter.dr_id')
            ?? data_get($currentUser, 'user_id')
            ?? ''
        );

        $payload = [
            'keluhan_utama' => $validated['keluhan_utama'] ?? null,
            'rps' => $validated['rps'] ?? null,
            'rpd' => $validated['rpd'] ?? null,
            'rpk' => $validated['rpk'] ?? null,
            'informasi_lain' => $validated['informasi_lain'] ?? null,
            'kepala' => $validated['kepala'] ?? null,
            'leher' => $validated['leher'] ?? null,
            'thorax' => $validated['thorax'] ?? null,
            'cor' => $validated['cor'] ?? null,
            'pulmo' => $validated['pulmo'] ?? null,
            'abdomen' => $validated['abdomen'] ?? null,
            'ekstremitas' => $validated['ekstremitas'] ?? null,
            'status_lokalis' => $validated['status_lokalis'] ?? null,
            'pemeriksaan_lain' => $validated['pemeriksaan_lain'] ?? null,
            'status_mental' => $validated['status_mental'] ?? null,
        ];

        // Hanya ikut menimpa ALERGI jika kirim field alergi, agar data lama tidak hilang.
        if (array_key_exists('alergi', $validated)) {
            $payload['alergi'] = (string) $validated['alergi'];
        }

        $data = $this->entryPemeriksaanService->saveAnamnesa(
            (string) $validatedQuery['trx_id'],
            $drId,
            (string) $pasien_id,
            $payload,
        );

        return SuccessResponse::make($data, 'save anamnesa successful');
    }

    public function deleteListRiwayatAnamnesa(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteListRiwayatAnamnesa(
            (string) $validated['trx_id']
        );

        return SuccessResponse::make($result, 'delete riwayat anamnesa successful');
    }

    // VITAL SIGN
    public function getVitalSign(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'list_riwayat_subyear' => ['nullable', 'string'],
        ])->validate();

        $vitalSign = $this->entryPemeriksaanService->getVitalSign(
            (string) $validated['trx_id'],
        );

        $listRiwayatVitalSign = $this->entryPemeriksaanService->getListRiwayatVitalSign(
            (string) $pasien_id,
            (string) ($validated['list_riwayat_subyear'] ?? self::DEFAULT_LIST_RIWAYAT_SUBYEAR)
        );

        return SuccessResponse::make([
            'vital_sign_data' => $vitalSign,
            'list_riwayat_vital_sign' => $listRiwayatVitalSign['data'],
        ], 'get vital sign successful');
    }

    public function saveVitalSign(Request $request)
    {
        $validatedQuery = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $validated = Validator::make($request->all(), [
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
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');

        $drId = (string) (
            data_get($currentUser, 'dr_id')
            ?? data_get($currentUser, 'dokter.dr_id')
            ?? data_get($currentUser, 'user_id')
            ?? ''
        );

        $data = $this->entryPemeriksaanService->saveVitalSign(
            (string) $validatedQuery['trx_id'],
            $drId,
            [
                'tensi' => $validated['tensi'] ?? null,
                'suhu' => $validated['suhu'] ?? null,
                'nadi' => $validated['nadi'] ?? null,
                'resp' => $validated['resp'] ?? null,
                'ku' => $validated['ku'] ?? null,
                'bb' => $validated['bb'] ?? null,
                'tb' => $validated['tb'] ?? null,
                'nyeri' => $validated['nyeri'] ?? null,
                'lk' => $validated['lk'] ?? null,
                'kesadaran' => $validated['kesadaran'] ?? null,
                'saturasi' => $validated['saturasi'] ?? null,
            ],
        );

        return SuccessResponse::make($data, 'save vital sign successful');
    }

    public function deleteListRiwayatVitalSign(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteListRiwayatVitalSign(
            (string) $validated['trx_id']
        );

        return SuccessResponse::make($result, 'delete riwayat vital sign successful');
    }

    // PERMASALAHAN MEDIS
    public function searchMasalahMedis(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'keyword' => ['nullable', 'string'],
        ])->validate();

        $data = $this->entryPemeriksaanService->searchMasalahMedis(
            (string) ($validated['keyword'] ?? '')
        );

        return SuccessResponse::make($data, 'search masalah medis successful');
    }

    public function getMasalahMedis(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $data = $this->entryPemeriksaanService->getMasalahMedis(
            (string) $validated['trx_id']
        );

        return SuccessResponse::make($data, 'get masalah medis successful');
    }

    public function saveMasalahMedis(Request $request)
    {
        $validatedQuery = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $validated = Validator::make($request->all(), [
            'id' => ['nullable', 'integer'],
            'nama_masalah' => ['required', 'string'],
            'sasaran' => ['nullable', 'string'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');

        $drId = (string) (
            data_get($currentUser, 'dr_id')
            ?? data_get($currentUser, 'dokter.dr_id')
            ?? data_get($currentUser, 'user_id')
            ?? ''
        );

        $userId = (string) (
            data_get($currentUser, 'user_id')
            ?? data_get($currentUser, 'id')
            ?? $drId
        );

        $data = $this->entryPemeriksaanService->saveMasalahMedis(
            (string) $validatedQuery['trx_id'],
            $drId,
            $userId,
            [
                'id' => $validated['id'] ?? null,
                'nama_masalah' => (string) $validated['nama_masalah'],
                'sasaran' => $validated['sasaran'] ?? null,
            ],
        );

        return SuccessResponse::make($data, 'save masalah medis successful');
    }

    public function deleteMasalahMedis(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteMasalahMedis(
            (string) $validated['trx_id'],
            (int) $validated['id'],
        );

        return SuccessResponse::make($result, 'delete masalah medis successful');

    }

    // DIAGNOSA & KASUS
    public function getDiagnosa(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getDiagnosa((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'get diagnosa successful');
    }

    public function searchDiagnosaMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchDiagnosaMaster((string) ($validated['q'] ?? ''));

        return SuccessResponse::make(['items' => $items], 'search diagnosa master successful');
    }

    public function saveDiagnosa(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'pasien_id' => ['nullable', 'string'],
            'dr_id' => ['required', 'string'],
            'user_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
            'kode_icd10' => ['nullable', 'string'],
            'diagnosa' => ['required', 'string'],
            'jenis' => ['nullable', 'string', 'in:primer,sekunder,banding,p,s,dd,d,1,0,2'],
            'ps' => ['nullable', 'integer', 'in:0,1,2'],
            'status_kasus' => ['nullable', 'integer', 'in:0,1'],
            'note' => ['nullable', 'string'],
            'dt_diagnosa' => ['nullable', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->saveDiagnosa(
            trxId: (string) $validated['trx_id'],
            pasienId: (string) ($validated['pasien_id'] ?? ''),
            drId: (string) $validated['dr_id'],
            userId: (string) ($validated['user_id'] ?? $validated['dr_id']),
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return SuccessResponse::make($result, 'save diagnosa successful');
    }

    public function updateStatusKasus(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'status_kasus' => ['required', 'integer', 'in:0,1'],
        ])->validate();

        $result = $this->entryPemeriksaanService->updateStatusKasus(
            (string) $validated['trx_id'],
            (int) $validated['status_kasus'],
        );

        return SuccessResponse::make($result, 'update status kasus successful');
    }

    public function deleteDiagnosa(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'diagnosa' => ['required', 'string'],
            'seq_no' => ['nullable', 'integer'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteDiagnosa(
            (string) $validated['trx_id'],
            (string) $validated['diagnosa'],
            isset($validated['seq_no']) ? (int) $validated['seq_no'] : null,
        );

        return SuccessResponse::make($result, 'delete diagnosa successful');
    }

    // PROSEDUR (ICD-9 CM)
    public function getProsedur(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getProsedur((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'get prosedur successful');
    }

    public function searchProsedurMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchProsedurMaster((string) ($validated['q'] ?? ''));

        return SuccessResponse::make(['items' => $items], 'search prosedur master successful');
    }

    public function saveProsedur(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'dr_id' => ['required', 'string'],
            'kode_icd9' => ['nullable', 'string'],
            'nama' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->saveProsedur(
            trxId: (string) $validated['trx_id'],
            drId: (string) $validated['dr_id'],
            payload: $validated,
        );

        return SuccessResponse::make($result, 'save prosedur successful');
    }

    public function deleteProsedur(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
            'nama' => ['nullable', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteProsedur(
            trxId: (string) $validated['trx_id'],
            id: (int) $validated['id'],
            nama: $validated['nama'] ?? null,
        );

        return SuccessResponse::make($result, 'delete prosedur successful');
    }

    // RESEP OBAT
    public function getResep(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getResep((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'get resep successful');
    }

    public function searchObatMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchObatMaster((string) ($validated['q'] ?? ''));

        return SuccessResponse::make(['items' => $items], 'search obat master successful');
    }

    public function saveResepItem(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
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
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');
        $drId = (string) (data_get($currentUser, 'dr_id') ?? data_get($currentUser, 'dokter.dr_id') ?? data_get($currentUser, 'user_id') ?? '');
        $userId = (string) (data_get($currentUser, 'user_id') ?? $drId);

        $result = $this->entryPemeriksaanService->saveResepItem(
            trxId: (string) $validated['trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
            poliId: (string) ($validated['poli_id'] ?? ''),
            namaPoli: (string) ($validated['nama_poli'] ?? ''),
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return SuccessResponse::make($result, 'save resep item successful');
    }

    public function deleteResepItem(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'id' => ['required', 'integer'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');
        $drId = (string) (data_get($currentUser, 'dr_id') ?? data_get($currentUser, 'dokter.dr_id') ?? data_get($currentUser, 'user_id') ?? '');
        $userId = (string) (data_get($currentUser, 'user_id') ?? $drId);

        $result = $this->entryPemeriksaanService->deleteResepItem(
            trxId: (string) $validated['trx_id'],
            id: (int) $validated['id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
        );

        return SuccessResponse::make($result, 'delete resep item successful');
    }

    public function deleteAllResep(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');
        $drId = (string) (data_get($currentUser, 'dr_id') ?? data_get($currentUser, 'dokter.dr_id') ?? data_get($currentUser, 'user_id') ?? '');
        $userId = (string) (data_get($currentUser, 'user_id') ?? $drId);

        $result = $this->entryPemeriksaanService->deleteAllResep(
            trxId: (string) $validated['trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
        );

        return SuccessResponse::make($result, 'delete all resep successful');
    }

    // TINDAKAN BILLING
    public function getTindakan(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getTindakan(
            (string) $validated['trx_id'],
            (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
        );

        return SuccessResponse::make($result, 'get tindakan successful');
    }

    public function searchTindakanMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
            'mode' => ['nullable', 'integer', 'in:0,1'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchTindakanMaster(
            (string) ($validated['q'] ?? ''),
            (int) ($validated['mode'] ?? 0),
        );

        return SuccessResponse::make(['items' => $items], 'search tindakan master successful');
    }

    public function saveTindakan(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'kode_tindakan' => ['required', 'string'],
            'mode' => ['nullable', 'string', 'in:Reguler,Cito,reguler,cito,0,1'],
            'keterangan' => ['nullable', 'string'],
            'harga' => ['nullable', 'numeric'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');
        $drId = (string) (data_get($currentUser, 'dr_id') ?? data_get($currentUser, 'dokter.dr_id') ?? data_get($currentUser, 'user_id') ?? '');
        $userId = (string) (data_get($currentUser, 'user_id') ?? $drId);

        $result = $this->entryPemeriksaanService->saveTindakan(
            trxId: (string) $validated['trx_id'],
            drId: $drId,
            userId: $userId,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $validated,
        );

        return SuccessResponse::make($result, 'save tindakan successful');
    }

    public function deleteTindakan(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'kode_tindakan' => ['required', 'string'],
            'seq_no' => ['nullable', 'integer'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ])->validate();

        $result = $this->entryPemeriksaanService->deleteTindakan(
            trxId: (string) $validated['trx_id'],
            tindakanId: (string) $validated['kode_tindakan'],
            seqNo: isset($validated['seq_no']) ? (int) $validated['seq_no'] : null,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
        );

        return SuccessResponse::make($result, 'delete tindakan successful');
    }

    // HISTORI & SUBMIT PEMERIKSAAN
    public function getHistoriKunjungan(Request $request, string $pasien_id)
    {
        $drId = (string) $request->query('dr_id', '');

        $items = $this->entryPemeriksaanService->getHistoriKunjungan($pasien_id, $drId);

        return SuccessResponse::make(['items' => $items], 'get histori kunjungan successful');
    }

    public function lihatResepHistori(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->lihatResepHistori((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'lihat resep histori successful');
    }

    public function submitPemeriksaan(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'trx_id' => ['required', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
            'rps' => ['required', 'string', 'min:10'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');
        $drId = (string) (data_get($currentUser, 'dr_id') ?? data_get($currentUser, 'dokter.dr_id') ?? data_get($currentUser, 'user_id') ?? '');
        $userId = (string) (data_get($currentUser, 'user_id') ?? $drId);

        $result = $this->entryPemeriksaanService->submitPemeriksaan(
            trxId: (string) $validated['trx_id'],
            pasienId: $pasien_id,
            drId: $drId,
            userId: $userId,
            perawatan: (string) ($validated['perawatan'] ?? self::DEFAULT_PERAWATAN),
            payload: $request->all(),
        );

        return SuccessResponse::make($result, 'submit pemeriksaan successful');
    }
}
