<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class EntryPemeriksaanController
{
    public function __construct(
        private readonly EntryPemeriksaanService $entryPemeriksaanService,
    ) {}

    // ANAMNESA
    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/anamnesa',
        operationId: 'entryAnamnesaGet',
        tags: ['Anamnesa'],
        summary: 'Get anamnesa for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'list_riwayat_subyear', in: 'query', required: false, description: 'Number of years of history to include', schema: new OA\Schema(type: 'integer', default: 5)),
            new OA\Parameter(name: 'with_list_riwayat', in: 'query', required: false, description: 'Include history list flag', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get anamnesa successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get anamnesa successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'anamnesa_data', type: 'object', description: 'Subjective and objective findings'),
                                new OA\Property(property: 'list_riwayat_anamnesa', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
            (string) $validated['list_riwayat_subyear']
        );

        return SuccessResponse::make([
            'anamnesa_data' => $anamnesa,
            'list_riwayat_anamnesa' => $listRiwayatAnamnesa['data'],
        ], 'get anamnesa successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/anamnesa',
        operationId: 'entryAnamnesaSave',
        tags: ['Anamnesa'],
        summary: 'Save anamnesa for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'keluhan_utama', type: 'string', nullable: true, example: 'Demam sejak 2 hari'),
                    new OA\Property(property: 'rps', type: 'string', nullable: true, description: 'Riwayat penyakit sekarang'),
                    new OA\Property(property: 'rpd', type: 'string', nullable: true, description: 'Riwayat penyakit dahulu'),
                    new OA\Property(property: 'rpk', type: 'string', nullable: true, description: 'Riwayat penyakit keluarga'),
                    new OA\Property(property: 'informasi_lain', type: 'string', nullable: true),
                    new OA\Property(property: 'kepala', type: 'string', nullable: true),
                    new OA\Property(property: 'leher', type: 'string', nullable: true),
                    new OA\Property(property: 'thorax', type: 'string', nullable: true),
                    new OA\Property(property: 'cor', type: 'string', nullable: true),
                    new OA\Property(property: 'pulmo', type: 'string', nullable: true),
                    new OA\Property(property: 'abdomen', type: 'string', nullable: true),
                    new OA\Property(property: 'ekstremitas', type: 'string', nullable: true),
                    new OA\Property(property: 'status_lokalis', type: 'string', nullable: true),
                    new OA\Property(property: 'pemeriksaan_lain', type: 'string', nullable: true),
                    new OA\Property(property: 'status_mental', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save anamnesa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

        $data = $this->entryPemeriksaanService->saveAnamnesa(
            (string) $validatedQuery['trx_id'],
            $drId,
            [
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
            ],
        );

        return SuccessResponse::make($data, 'save anamnesa successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/anamnesa/riwayat/delete',
        operationId: 'entryAnamnesaRiwayatDelete',
        tags: ['Anamnesa'],
        summary: 'Delete anamnesa history entries for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete riwayat anamnesa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/vital_sign',
        operationId: 'entryVitalSignGet',
        tags: ['Vital Sign'],
        summary: 'Get vital signs for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'list_riwayat_subyear', in: 'query', required: false, description: 'Number of years of history to include', schema: new OA\Schema(type: 'integer', default: 5)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get vital sign successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get vital sign successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'vital_sign_data', type: 'object'),
                                new OA\Property(property: 'list_riwayat_vital_sign', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
            (string) ($validated['list_riwayat_subyear'] ?? '5')
        );

        return SuccessResponse::make([
            'vital_sign_data' => $vitalSign,
            'list_riwayat_vital_sign' => $listRiwayatVitalSign['data'],
        ], 'get vital sign successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/vital_sign',
        operationId: 'entryVitalSignSave',
        tags: ['Vital Sign'],
        summary: 'Save vital signs for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'tensi', type: 'string', nullable: true, example: '120/80'),
                    new OA\Property(property: 'suhu', type: 'string', nullable: true, example: '36.5'),
                    new OA\Property(property: 'nadi', type: 'string', nullable: true, example: '80'),
                    new OA\Property(property: 'resp', type: 'string', nullable: true, example: '20'),
                    new OA\Property(property: 'ku', type: 'string', nullable: true, description: 'Keadaan umum'),
                    new OA\Property(property: 'bb', type: 'string', nullable: true, description: 'Body weight (kg)'),
                    new OA\Property(property: 'tb', type: 'string', nullable: true, description: 'Body height (cm)'),
                    new OA\Property(property: 'nyeri', type: 'string', nullable: true),
                    new OA\Property(property: 'lk', type: 'string', nullable: true, description: 'Lingkar kepala'),
                    new OA\Property(property: 'kesadaran', type: 'string', nullable: true),
                    new OA\Property(property: 'saturasi', type: 'string', nullable: true, example: '98'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save vital sign successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/vital_sign/riwayat/delete',
        operationId: 'entryVitalSignRiwayatDelete',
        tags: ['Vital Sign'],
        summary: 'Delete vital sign history entries for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete riwayat vital sign successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/permasalahan_medis/search',
        operationId: 'entryMasalahMedisSearch',
        tags: ['Permasalahan Medis'],
        summary: 'Search medical problem master data',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'keyword', in: 'query', required: false, description: 'Search keyword for problem name or therapy target', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'search masalah medis successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'search masalah medis successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object'), description: 'Matching medical problems (max 25)'),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/permasalahan_medis',
        operationId: 'entryMasalahMedisGet',
        tags: ['Permasalahan Medis'],
        summary: 'Get medical problems and therapy targets for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get masalah medis successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get masalah medis successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'trx_id', type: 'string'),
                                new OA\Property(property: 'items', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'summary', type: 'object', description: 'Medical problem and treatment refusal summary'),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/permasalahan_medis',
        operationId: 'entryMasalahMedisSave',
        tags: ['Permasalahan Medis'],
        summary: 'Create or update a medical problem',
        description: 'Pass `id` to update an existing problem; omit it to create a new one.',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nama_masalah'],
                properties: [
                    new OA\Property(property: 'id', type: 'integer', nullable: true, description: 'Existing problem ID; omit when creating'),
                    new OA\Property(property: 'nama_masalah', type: 'string', example: 'Nyeri akut'),
                    new OA\Property(property: 'sasaran', type: 'string', nullable: true, description: 'Therapy target; defaults to a template when empty'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save masalah medis successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/permasalahan_medis/delete',
        operationId: 'entryMasalahMedisDelete',
        tags: ['Permasalahan Medis'],
        summary: 'Delete a medical problem',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'id'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'id', type: 'integer', example: 1),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete masalah medis successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/diagnosa',
        operationId: 'entryDiagnosaGet',
        tags: ['Diagnosa'],
        summary: 'Get diagnoses for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get diagnosa successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get diagnosa successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'trx_id', type: 'string'),
                                new OA\Property(property: 'status_kasus', type: 'integer', nullable: true, description: '0 = baru, 1 = lama'),
                                new OA\Property(property: 'status_kasus_key', type: 'string', nullable: true, enum: ['baru', 'lama']),
                                new OA\Property(property: 'has_primer', type: 'boolean'),
                                new OA\Property(property: 'items', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getDiagnosa(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getDiagnosa((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'get diagnosa successful');
    }

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/diagnosa/master',
        operationId: 'entryDiagnosaMasterSearch',
        tags: ['Diagnosa'],
        summary: 'Search ICD-10 diagnosis master data',
        description: 'Returns an empty item list when `q` is empty.',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Code or diagnosis name', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'search diagnosa master successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'search diagnosa master successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'items', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function searchDiagnosaMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchDiagnosaMaster((string) ($validated['q'] ?? ''));

        return SuccessResponse::make(['items' => $items], 'search diagnosa master successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/diagnosa',
        operationId: 'entryDiagnosaSave',
        tags: ['Diagnosa'],
        summary: 'Save a diagnosis for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'dr_id', 'diagnosa'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'pasien_id', type: 'string', nullable: true),
                    new OA\Property(property: 'dr_id', type: 'string', example: 'DR001'),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                    new OA\Property(property: 'perawatan', type: 'string', enum: ['RJ', 'RI'], nullable: true, default: 'RJ'),
                    new OA\Property(property: 'kode_icd10', type: 'string', nullable: true, example: 'I10'),
                    new OA\Property(property: 'diagnosa', type: 'string', example: 'Essential (primary) hypertension'),
                    new OA\Property(property: 'jenis', type: 'string', nullable: true, enum: ['primer', 'sekunder', 'banding', 'p', 's', 'dd', 'd', '1', '0', '2']),
                    new OA\Property(property: 'ps', type: 'integer', nullable: true, enum: [0, 1, 2], description: 'Diagnosis type flag'),
                    new OA\Property(property: 'status_kasus', type: 'integer', nullable: true, enum: [0, 1], description: '0 = baru, 1 = lama'),
                    new OA\Property(property: 'note', type: 'string', nullable: true),
                    new OA\Property(property: 'dt_diagnosa', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save diagnosa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
            perawatan: (string) ($validated['perawatan'] ?? 'RJ'),
            payload: $validated,
        );

        return SuccessResponse::make($result, 'save diagnosa successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/diagnosa/kasus',
        operationId: 'entryDiagnosaKasusUpdate',
        tags: ['Diagnosa'],
        summary: 'Update case status for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'status_kasus'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'status_kasus', type: 'integer', enum: [0, 1], description: '0 = baru, 1 = lama'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'update status kasus successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/diagnosa/delete',
        operationId: 'entryDiagnosaDelete',
        tags: ['Diagnosa'],
        summary: 'Delete a diagnosis',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'diagnosa'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'diagnosa', type: 'string', description: 'Diagnosis text or code to delete'),
                    new OA\Property(property: 'seq_no', type: 'integer', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete diagnosa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/prosedur',
        operationId: 'entryProsedurGet',
        tags: ['Prosedur'],
        summary: 'Get procedures (ICD-9 CM) for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Examination/visit ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get prosedur successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get prosedur successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'trx_id', type: 'string'),
                                new OA\Property(property: 'items', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getProsedur(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->entryPemeriksaanService->getProsedur((string) $validated['trx_id']);

        return SuccessResponse::make($result, 'get prosedur successful');
    }

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/prosedur/master',
        operationId: 'entryProsedurMasterSearch',
        tags: ['Prosedur'],
        summary: 'Search ICD-9 CM procedure master data',
        description: 'Returns an empty item list when `q` is empty.',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Code or procedure name', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'search prosedur master successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'search prosedur master successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'items', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function searchProsedurMaster(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'q' => ['nullable', 'string'],
        ])->validate();

        $items = $this->entryPemeriksaanService->searchProsedurMaster((string) ($validated['q'] ?? ''));

        return SuccessResponse::make(['items' => $items], 'search prosedur master successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/prosedur',
        operationId: 'entryProsedurSave',
        tags: ['Prosedur'],
        summary: 'Save a procedure (ICD-9 CM) for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'dr_id', 'nama'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'dr_id', type: 'string', example: 'DR001'),
                    new OA\Property(property: 'kode_icd9', type: 'string', nullable: true, example: '89.7'),
                    new OA\Property(property: 'nama', type: 'string', example: 'General physical examination'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save prosedur successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/entry_pemeriksaan/prosedur/delete',
        operationId: 'entryProsedurDelete',
        tags: ['Prosedur'],
        summary: 'Delete a procedure',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['trx_id', 'id'],
                properties: [
                    new OA\Property(property: 'trx_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'id', type: 'integer', example: 1),
                    new OA\Property(property: 'nama', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete prosedur successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
}
