<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'RSIY PDHI API',
    description: 'REST API documentation for the RSIY PDHI backend. Authentication uses Sanctum SPA sessions (cookies). For browser/SPA clients: call `GET /api/csrf-token` first, then send the `X-XSRF-TOKEN` header on mutating requests.',
)]
#[OA\Server(
    url: \L5_SWAGGER_CONST_HOST,
    description: 'Application server',
)]
#[OA\Tag(name: 'Auth', description: 'Registration, login, logout, password change, and the authenticated user')]
#[OA\Tag(name: 'Dashboard', description: 'Dashboard layout menus for the authenticated user')]
#[OA\Tag(name: 'Pasien', description: 'Rawat jalan patient worklist per poliklinik and doctor')]
#[OA\Tag(name: 'Rekam Medis', description: 'Patient medical record history, visit details, lab and radiology results')]
#[OA\Tag(name: 'Anamnesa', description: 'Entry pemeriksaan: anamnesa (subjective and objective findings)')]
#[OA\Tag(name: 'Vital Sign', description: 'Entry pemeriksaan: vital signs')]
#[OA\Tag(name: 'Permasalahan Medis', description: 'Entry pemeriksaan: medical problems and therapy targets')]
#[OA\Tag(name: 'Diagnosa', description: 'Entry pemeriksaan: diagnoses (ICD-10), case status, and the diagnosis master search')]
#[OA\Tag(name: 'Prosedur', description: 'Entry pemeriksaan: procedures (ICD-9 CM) and the procedure master search')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'apiKey',
    in: 'cookie',
    name: 'rsiypdhi_session',
    description: 'Sanctum SPA session cookie. Request GET /api/csrf-token first, then send the X-XSRF-TOKEN header on mutating requests.',
)]
final class OpenApi
{
    #[OA\Get(
        path: '/api/csrf-token',
        operationId: 'csrfToken',
        tags: ['Auth'],
        summary: 'Get a CSRF token for SPA requests',
        description: 'Call this before mutating requests, then send the token in the `X-XSRF-TOKEN` header.',
        responses: [
            new OA\Response(
                response: 200,
                description: 'CSRF token retrieved',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string', example: 'abc123...'),
                    ],
                ),
            ),
        ],
    )]
    public function csrfToken(): void {}
}
