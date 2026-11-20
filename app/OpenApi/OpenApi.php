<?php

namespace App\OpenApi;

use OpenApi\Spec as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'RSIY PDHI API',
    description: 'REST API documentation for the RSIY PDHI backend. Authentication uses Sanctum SPA sessions (cookies).',
)]
#[OA\Server(
    url: 'http://localhost:8000',
    description: 'Local development server',
)]
#[OA\Tag(
    name: 'Auth',
    description: 'Registration, login, logout, and the authenticated user',
)]
#[OA\Security\Scheme(
    component: 'sanctum',
    type: 'apiKey',
    in: 'cookie',
    name: 'rsiypdhi_session',
    description: 'Sanctum SPA session cookie. Request GET /sanctum/csrf-cookie first, then send the X-XSRF-TOKEN header on mutating requests.',
)]
final class OpenApi {}
