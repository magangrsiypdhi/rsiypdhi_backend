<?php

namespace App\Http\Controllers;

use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Http\Services\AsesmenAwalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan',
        operationId: 'asesmenAwalKeperawatanGet',
        tags: ['Asesmen Awal'],
        summary: 'Get asesmen awal keperawatan for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: true, description: 'Visit/transaction ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get asesmen keperawatan successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get asesmen keperawatan successful'),
                        new OA\Property(property: 'data', type: 'object', properties: [
                            new OA\Property(property: 'meta', type: 'object'),
                            new OA\Property(property: 'resiko_tinggi', type: 'boolean'),
                            new OA\Property(property: 'diagnosa_list', type: 'array', items: new OA\Items(type: 'object')),
                            new OA\Property(property: 'rekonsiliasi_list', type: 'array', items: new OA\Items(type: 'object')),
                        ]),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan',
        operationId: 'asesmenAwalSaveAll',
        tags: ['Asesmen Awal'],
        summary: 'Save the complete rawat jalan asesmen awal payload',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                    new OA\Property(property: 'resiko_tinggi', type: 'boolean', nullable: true),
                    new OA\Property(property: 'tindakan_mandiri', type: 'string', nullable: true),
                    new OA\Property(property: 'pengkajian_keperawatan', type: 'object', nullable: true),
                    new OA\Property(property: 'risiko_jatuh_gizi', type: 'object', nullable: true),
                    new OA\Property(property: 'asesmen_psikologis', type: 'object', nullable: true),
                    new OA\Property(property: 'pengkajian_spiritual', type: 'object', nullable: true),
                    new OA\Property(property: 'asesmen_lanjutan', type: 'object', nullable: true),
                    new OA\Property(property: 'asesmen_hd', type: 'object', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save asesmen awal successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/resiko_tinggi',
        operationId: 'asesmenAwalResikoTinggiSave',
        tags: ['Asesmen Awal'],
        summary: 'Save the high risk (kondisi khusus) status',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'resiko_tinggi', type: 'boolean', default: false),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save resiko tinggi successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/tindakan_mandiri',
        operationId: 'asesmenAwalTindakanMandiriSave',
        tags: ['Asesmen Awal'],
        summary: 'Save independent nursing actions',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'tindakan_keperawatan_mandiri', type: 'string', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save tindakan mandiri successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/obat/master',
        operationId: 'asesmenAwalMasterObatSearch',
        tags: ['Asesmen Awal'],
        summary: 'Search medicine master data for rekonsiliasi obat',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Medicine name keyword', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'search master obat successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'search master obat successful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/obat',
        operationId: 'asesmenAwalRekonsiliasiObatAdd',
        tags: ['Asesmen Awal'],
        summary: 'Add a medicine to rekonsiliasi obat',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id', 'nama_obat'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'nama_obat', type: 'string', example: 'Amlodipine'),
                    new OA\Property(property: 'dosis', type: 'string', nullable: true),
                    new OA\Property(property: 'penggunaan_terakhir', type: 'string', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'add rekonsiliasi obat successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/obat/delete',
        operationId: 'asesmenAwalRekonsiliasiObatDelete',
        tags: ['Asesmen Awal'],
        summary: 'Delete a medicine from rekonsiliasi obat',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id', 'id_obat'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'id_obat', type: 'integer', example: 1),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete rekonsiliasi obat successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 404, description: 'Record not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/diagnosa/master',
        operationId: 'asesmenAwalMasterDiagnosaSearch',
        tags: ['Asesmen Awal'],
        summary: 'Search nursing diagnosis master data',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Diagnosis code or name', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'search master diagnosa successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'search master diagnosa successful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/diagnosa',
        operationId: 'asesmenAwalDiagnosaStore',
        tags: ['Asesmen Awal'],
        summary: 'Add a nursing diagnosis for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id', 'diagnosa'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'diagnosa', type: 'string', example: 'Risiko jatuh'),
                    new OA\Property(property: 'penyakit_id', type: 'string', nullable: true),
                    new OA\Property(property: 'id_template', type: 'string', nullable: true),
                    new OA\Property(property: 'perawat_id', type: 'string', nullable: true),
                    new OA\Property(property: 'nama_perawat', type: 'string', nullable: true),
                    new OA\Property(property: 'is_hd', type: 'boolean', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'store diagnosa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 409, description: 'Duplicate diagnosa', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/keperawatan/diagnosa/delete',
        operationId: 'asesmenAwalDiagnosaDelete',
        tags: ['Asesmen Awal'],
        summary: 'Delete a nursing diagnosis',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id', 'seq_no'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'seq_no', type: 'integer', example: 1),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'delete diagnosa successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 404, description: 'Record not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/psikososial',
        operationId: 'asesmenAwalPsikososialGet',
        tags: ['Asesmen Awal'],
        summary: 'Get asesmen psikososial for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: true, description: 'Visit/transaction ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get asesmen psikososial successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get asesmen psikososial successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/psikososial',
        operationId: 'asesmenAwalPsikososialStore',
        tags: ['Asesmen Awal'],
        summary: 'Save asesmen psikososial, status ekonomi, and bimbingan',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'ass_psikologis', type: 'string', nullable: true, enum: ['tenang', 'cemas', 'takut', 'marah', 'sedih', 'kecenderungan bunuh diri']),
                    new OA\Property(property: 'masalah_perilaku', type: 'boolean', nullable: true),
                    new OA\Property(property: 'gangguan_jiwa', type: 'boolean', nullable: true),
                    new OA\Property(property: 'hub_dengan_keluarga', type: 'string', nullable: true),
                    new OA\Property(property: 'tempat_tinggal', type: 'string', nullable: true),
                    new OA\Property(property: 'status_ekonomi', type: 'string', nullable: true, enum: ['baik', 'cukup', 'kurang']),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save asesmen psikososial successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/lanjutan',
        operationId: 'asesmenAwalLanjutanGet',
        tags: ['Asesmen Awal'],
        summary: 'Get asesmen lanjutan (pencegahan risiko jatuh) for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: false, description: 'Visit/transaction ID; resolved from banner when empty', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get asesmen lanjutan successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get asesmen lanjutan successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function showLanjutan(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? ''));

        $data = $this->asesmenAwalService->getDetailLanjutan((string) $pasien_id, $medisId);

        if ($data['meta']['medis_id'] === '') {
            return ErrorResponse::make(422, 'Parameter medis_id tidak ditemukan dari Banner.');
        }

        return SuccessResponse::make($data, 'get asesmen lanjutan successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/lanjutan',
        operationId: 'asesmenAwalLanjutanStore',
        tags: ['Asesmen Awal'],
        summary: 'Save langkah pencegahan risiko jatuh',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'tindakan_resiko_jatuh', type: 'string', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save asesmen lanjutan successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/risiko_jatuh_gizi',
        operationId: 'asesmenAwalRisikoJatuhGiziGet',
        tags: ['Asesmen Awal'],
        summary: 'Get risiko jatuh, skrining gizi, nyeri, and edukasi for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: true, description: 'Visit/transaction ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get risiko jatuh gizi successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get risiko jatuh gizi successful'),
                        new OA\Property(property: 'data', type: 'object', properties: [
                            new OA\Property(property: 'risiko_jatuh', type: 'object'),
                            new OA\Property(property: 'skrining_gizi', type: 'object'),
                            new OA\Property(property: 'nyeri', type: 'object'),
                            new OA\Property(property: 'kebutuhan_edukasi', type: 'object'),
                            new OA\Property(property: 'hemodialisis', type: 'object', nullable: true),
                        ]),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/risiko_jatuh_gizi',
        operationId: 'asesmenAwalRisikoJatuhGiziStore',
        tags: ['Asesmen Awal'],
        summary: 'Save risiko jatuh, skrining gizi, nyeri, and edukasi',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'risiko_jatuh', type: 'object', nullable: true),
                    new OA\Property(property: 'skrining_gizi', type: 'object', nullable: true),
                    new OA\Property(property: 'nyeri', type: 'object', nullable: true),
                    new OA\Property(property: 'kebutuhan_edukasi', type: 'object', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save risiko jatuh gizi successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/pengkajian_keperawatan',
        operationId: 'asesmenAwalPengkajianKeperawatanGet',
        tags: ['Asesmen Awal'],
        summary: 'Get pengkajian keperawatan for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: true, description: 'Visit/transaction ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get pengkajian keperawatan successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get pengkajian keperawatan successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/pengkajian_keperawatan/latest',
        operationId: 'asesmenAwalPengkajianKeperawatanLatest',
        tags: ['Asesmen Awal'],
        summary: 'Get the latest previous pengkajian for prefill',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'dr_id', in: 'query', required: true, description: 'Doctor ID', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'exclude_medis_id', in: 'query', required: false, description: 'Visit to exclude (usually the current one)', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get latest riwayat successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get latest riwayat successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/pengkajian_keperawatan/history',
        operationId: 'asesmenAwalPengkajianKeperawatanHistory',
        tags: ['Asesmen Awal'],
        summary: 'Get cursor-based pengkajian history for a patient',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'cursor', in: 'query', required: false, description: 'Last MEDIS_ID from the previous page', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15, minimum: 1, maximum: 50)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get history successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get history successful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'meta', type: 'object', properties: [
                            new OA\Property(property: 'next_cursor', type: 'string', nullable: true),
                            new OA\Property(property: 'has_more', type: 'boolean'),
                        ]),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/pengkajian_keperawatan',
        operationId: 'asesmenAwalPengkajianKeperawatanStore',
        tags: ['Asesmen Awal'],
        summary: 'Save pengkajian keperawatan (anamnesa, vital sign, alergi)',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'keluhan_utama', type: 'string', nullable: true),
                    new OA\Property(property: 'riwayat_sekarang', type: 'string', nullable: true),
                    new OA\Property(property: 'rpd_list', type: 'array', nullable: true, items: new OA\Items(type: 'object')),
                    new OA\Property(property: 'rpk_list', type: 'array', nullable: true, items: new OA\Items(type: 'object')),
                    new OA\Property(property: 'informasi_lain', type: 'string', nullable: true),
                    new OA\Property(property: 'alergi', type: 'string', nullable: true),
                    new OA\Property(property: 'metode_anamnesa', type: 'string', nullable: true),
                    new OA\Property(property: 'sumber_anamnesa', type: 'string', nullable: true),
                    new OA\Property(property: 'alat_bantu', type: 'string', nullable: true),
                    new OA\Property(property: 'cacat_adl', type: 'string', nullable: true),
                    new OA\Property(property: 'cacat_adl_keterangan', type: 'string', nullable: true),
                    new OA\Property(property: 'vital_sign', type: 'object', nullable: true),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save pengkajian keperawatan successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/spiritual',
        operationId: 'asesmenAwalSpiritualGet',
        tags: ['Asesmen Awal'],
        summary: 'Get pengkajian spiritual for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: false, description: 'Visit/transaction ID; resolved from banner when empty', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get pengkajian spiritual successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get pengkajian spiritual successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function showSpiritual(Request $request, string $pasien_id)
    {
        $medisId = trim((string) ($request->query('medis_id') ?? ''));

        $data = $this->asesmenAwalService->getDetailSpiritual((string) $pasien_id, $medisId);

        if ($data['meta']['medis_id'] === '') {
            return ErrorResponse::make(422, 'Parameter medis_id tidak ditemukan dari Banner.');
        }

        return SuccessResponse::make($data, 'get pengkajian spiritual successful');
    }

    #[OA\Post(
        path: '/api/rawat_jalan/pasien/{pasien_id}/asesmen_awal/spiritual',
        operationId: 'asesmenAwalSpiritualStore',
        tags: ['Asesmen Awal'],
        summary: 'Save pengkajian spiritual',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['medis_id'],
                properties: [
                    new OA\Property(property: 'medis_id', type: 'string', example: 'TRX001'),
                    new OA\Property(property: 'baligh', type: 'boolean', nullable: true),
                    new OA\Property(property: 'halangan_ibadah', type: 'boolean', nullable: true),
                    new OA\Property(property: 'thoharoh_berwudhu', type: 'boolean', nullable: true),
                    new OA\Property(property: 'posisi_sholat', type: 'string', nullable: true, enum: ['berdiri', 'duduk', 'berbaring']),
                    new OA\Property(property: 'diagnosa_spiritual', type: 'string', nullable: true),
                    new OA\Property(property: 'bimbingan_spiritual', type: 'boolean', nullable: true),
                    new OA\Property(property: 'bimbingan_ibadah', type: 'boolean', nullable: true),
                    new OA\Property(property: 'nilai_keyakinan', type: 'boolean', nullable: true),
                    new OA\Property(property: 'tambahan_spiritual', type: 'array', nullable: true, items: new OA\Items(type: 'string')),
                    new OA\Property(property: 'user_id', type: 'string', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'save pengkajian spiritual successful',
                content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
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
