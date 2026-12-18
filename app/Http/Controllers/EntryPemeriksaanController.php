<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EntryPemeriksaanController
{
    public function __construct(
        private readonly EntryPemeriksaanService $entryPemeriksaanService,
    ) {}

    public function getAnamnesa(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'trx_id'    => ['required', 'string'],
            'list_riwayat_subyear' => ['nullable', 'string'],
            'with_list_riwayat' => ['nullable', 'string'],
        ])->validate();

        $anamnesa = $this->entryPemeriksaanService->getAnamnesa(
            (string) $validated['trx_id'],
            (string) $pasien_id,
        );

        $listRiwayatAnamnesa = $this->entryPemeriksaanService->getListRiwayatAnamnesa(
            (string) $pasien_id,
            (string) $validated['list_riwayat_subyear']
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
            'keluhan_utama'    => ['nullable', 'string'],
            'rps'              => ['nullable', 'string'],
            'rpd'              => ['nullable', 'string'],
            'rpk'              => ['nullable', 'string'],
            'informasi_lain'   => ['nullable', 'string'],
            'kepala'           => ['nullable', 'string'],
            'leher'            => ['nullable', 'string'],
            'thorax'           => ['nullable', 'string'],
            'cor'              => ['nullable', 'string'],
            'pulmo'            => ['nullable', 'string'],
            'abdomen'          => ['nullable', 'string'],
            'ekstremitas'      => ['nullable', 'string'],
            'status_lokalis'   => ['nullable', 'string'],
            'pemeriksaan_lain' => ['nullable', 'string'],
            'status_mental'    => ['nullable', 'string'],
        ])->validate();

        $currentUser = $request->attributes->get('getCurrentUser');

        $drId = (string) (
            data_get($currentUser, 'dr_id')
            ?? data_get($currentUser, 'dokter.dr_id')
            ?? data_get($currentUser, 'user_id')
            ?? ''
        );

        $data = $this->entryPemeriksaanService->saveAnamnesa(
            (string) $validatedQuery['trx_id'],
            $drId,
            [
                'keluhan_utama'    => $validated['keluhan_utama'] ?? null,
                'rps'              => $validated['rps'] ?? null,
                'rpd'              => $validated['rpd'] ?? null,
                'rpk'              => $validated['rpk'] ?? null,
                'informasi_lain'   => $validated['informasi_lain'] ?? null,
                'kepala'           => $validated['kepala'] ?? null,
                'leher'            => $validated['leher'] ?? null,
                'thorax'           => $validated['thorax'] ?? null,
                'cor'              => $validated['cor'] ?? null,
                'pulmo'            => $validated['pulmo'] ?? null,
                'abdomen'          => $validated['abdomen'] ?? null,
                'ekstremitas'      => $validated['ekstremitas'] ?? null,
                'status_lokalis'   => $validated['status_lokalis'] ?? null,
                'pemeriksaan_lain' => $validated['pemeriksaan_lain'] ?? null,
                'status_mental'    => $validated['status_mental'] ?? null,
            ],
        );

        return SuccessResponse::make($data, 'save anamnesa successful');
    }

    public function getVitalSign(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'trx_id'                => ['required', 'string'],
            'list_riwayat_subyear'  => ['nullable', 'string'],
        ])->validate();

        $vitalSign = $this->entryPemeriksaanService->getVitalSign(
            (string) $validated['trx_id'],
        );

        $listRiwayatVitalSign = $this->entryPemeriksaanService->getListRiwayatVitalSign(
            (string) $pasien_id,
            (string) ($validated['list_riwayat_subyear'] ?? '5')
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
            'tensi'     => ['nullable', 'string'],
            'suhu'      => ['nullable', 'string'],
            'nadi'      => ['nullable', 'string'],
            'resp'      => ['nullable', 'string'],
            'ku'        => ['nullable', 'string'],
            'bb'        => ['nullable', 'string'],
            'tb'        => ['nullable', 'string'],
            'nyeri'     => ['nullable', 'string'],
            'lk'        => ['nullable', 'string'],
            'kesadaran' => ['nullable', 'string'],
            'saturasi'  => ['nullable', 'string'],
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
                'tensi'     => $validated['tensi'] ?? null,
                'suhu'      => $validated['suhu'] ?? null,
                'nadi'      => $validated['nadi'] ?? null,
                'resp'      => $validated['resp'] ?? null,
                'ku'        => $validated['ku'] ?? null,
                'bb'        => $validated['bb'] ?? null,
                'tb'        => $validated['tb'] ?? null,
                'nyeri'     => $validated['nyeri'] ?? null,
                'lk'        => $validated['lk'] ?? null,
                'kesadaran' => $validated['kesadaran'] ?? null,
                'saturasi'  => $validated['saturasi'] ?? null,
            ],
        );

        return SuccessResponse::make($data, 'save vital sign successful');
    }
}