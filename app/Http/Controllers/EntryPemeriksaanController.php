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

    public function getAnamnesa(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id'    => ['required', 'string'],
            'pasien_id' => ['required', 'string'],
        ])->validate();

        $data = $this->entryPemeriksaanService->getAnamnesa(
            (string) $validated['trx_id'],
            (string) $validated['pasien_id'],
        );

        return SuccessResponse::make($data, 'get anamnesa successful');
    }

    public function saveAnamnesa(Request $request)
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
}