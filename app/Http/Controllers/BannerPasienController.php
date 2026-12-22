<?php

namespace App\Http\Controllers;

use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Http\Services\BannerPasienService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class BannerPasienController
{
    public function __construct(
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    #[OA\Get(
        path: '/api/rawat_jalan/pasien/{pasien_id}/banner',
        operationId: 'rawatJalanBannerPasien',
        tags: ['Pasien'],
        summary: 'Get patient banner data for a visit',
        parameters: [
            new OA\Parameter(name: 'pasien_id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'medis_id', in: 'query', required: false, description: 'Visit/transaction ID', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'get banner pasien successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'get banner pasien successful'),
                        new OA\Property(property: 'data', type: 'object', properties: [
                            new OA\Property(property: 'patient', type: 'object'),
                            new OA\Property(property: 'visit', type: 'object'),
                        ]),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 404, description: 'Record not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getBannerPasien(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['nullable', 'string'],
        ])->validate();

        $payload = $this->bannerPasienService->getBannerData(
            (string) $pasien_id,
            (string) ($validated['medis_id'] ?? ''),
        );

        if (! $payload) {
            return ErrorResponse::make(404, 'Data pasien tidak ditemukan.');
        }

        return SuccessResponse::make($payload, 'get banner pasien successful');
    }
}
