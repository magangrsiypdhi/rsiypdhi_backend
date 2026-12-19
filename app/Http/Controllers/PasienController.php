<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\PasienService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class PasienController
{
    public function __construct(
        private readonly PasienService $pasienService,
    ) {}

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/list',
        operationId: 'rawatJalanPasienList',
        tags: ['Pasien'],
        summary: 'Get rawat jalan patient list',
        parameters: [
            new OA\Parameter(name: 'status_periksa', in: 'query', required: false, description: 'Filter by exam status', schema: new OA\Schema(type: 'string', enum: ['belum', 'sudah', 'mutasi_ranap', 'semua'])),
            new OA\Parameter(name: 'tanggal', in: 'query', required: true, description: 'Date (Y-m-d)', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-18')),
            new OA\Parameter(name: 'poli_id', in: 'query', required: true, description: 'Poliklinik ID', schema: new OA\Schema(type: 'string', example: 'POLI001')),
            new OA\Parameter(name: 'dr_id', in: 'query', required: true, description: 'Doctor ID', schema: new OA\Schema(type: 'string', example: 'DR001')),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Search keyword (max 100 chars)', schema: new OA\Schema(type: 'string', maxLength: 100)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get pasien list successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get pasien list successful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getPasienList(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'status_periksa' => ['nullable', 'string', 'in:belum,sudah,mutasi_ranap,semua'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'poli_id' => ['required', 'string'],
            'dr_id' => ['required', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getPasienList([
            'statusPeriksa' => (string) ($validated['status_periksa'] ?? 'belum'),
            'tanggal' => (string) $validated['tanggal'],
            'poli_id' => (string) $validated['poli_id'],
            'dr_id' => (string) $validated['dr_id'],
            'search' => $validated['search'] ?? null,
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ]);

        return SuccessResponse::make($data['data'], 'get pasien list successful', 200, $data['meta']);
    }

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/rekam_medis/riwayat_kunjungan',
        operationId: 'rekamMedisRiwayatKunjungan',
        tags: ['Rekam Medis'],
        summary: 'Get patient visit history (rekam medis)',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'dr_id', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get riwayat kunjungan succesful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get riwayat kunjungan succesful'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getRiwayatKunjunganPasien(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'dr_id' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getRiwayatKunjunganPasien([
            'dr_id' => (string) ($validated['dr_id'] ?? ''),
            'pasien_id' => $pasien_id,
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ]);

        return SuccessResponse::make($data['data'], 'get riwayat kunjungan succesful', 200, $data['meta']);
    }

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/rekam_medis/detail_kunjungan',
        operationId: 'rekamMedisDetailKunjungan',
        tags: ['Rekam Medis'],
        summary: 'Get patient visit detail (rekam medis)',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, description: 'Transaction/visit ID', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'dr_id', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'rawat', in: 'query', required: true, description: 'Care type', schema: new OA\Schema(type: 'string', enum: ['RJ', 'RI'])),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get detail riwayat kunjungan successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get detail riwayat kunjungan successful'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getDetailRiwayatKunjunganPasien(
        Request $request,
        string $pasien_id,
    ) {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'rawat' => ['required', 'in:RJ,RI'],
        ])->validate();

        $data = $this->pasienService->getDetailRiwayatKunjunganPasien([
            'trx_id' => $validated['trx_id'],
            'pasien_id' => $pasien_id,
            'dr_id' => (string) ($validated['dr_id'] ?? ''),
            'rawat' => $validated['rawat'],
        ]);

        return SuccessResponse::make(
            $data,
            'get detail riwayat kunjungan successful'
        );
    }

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/rekam_medis/lab_radiologi',
        operationId: 'rekamMedisLabRadiologi',
        tags: ['Rekam Medis'],
        summary: 'Get lab and radiology results for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'trx_id', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'rawat', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get lab & radiologi successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get lab & radiologi successful'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'lab', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'radiologi', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getLabRadiologi(
        Request $request,
        string $pasien_id,
    ) {
        Log::info('pasien_id', ['pasien_id' => $pasien_id]);

        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'rawat' => ['required', 'string'],
        ])->validate();

        $labData = $this->pasienService->getLab([
            'rawat' => $validated['rawat'],
            'trxId' => $validated['trx_id'],
        ]);

        $radiologiData = $this->pasienService->getLab([
            'rawat' => $validated['rawat'],
            'trxId' => $validated['trx_id'],
        ]);

        return SuccessResponse::make([
            'lab' => $labData['data'],
            'radiologi' => $radiologiData['data'],
        ], 'get lab & radiologi successful');
    }
}
