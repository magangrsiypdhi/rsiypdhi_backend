<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\AuthService;
use App\Rules\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use OpenApi\Spec as OA;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    #[OA\Operation\Post(
        path: '/api/auth/register',
        operationId: 'authRegister',
        tags: ['Auth'],
        summary: 'Register a new user',
        description: 'Creates a user, assigns the default `user` and `patient` roles, and starts an authenticated session.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    'name' => new OA\Schema(type: 'string', maxLength: 255, example: 'Jane Doe'),
                    'email' => new OA\Schema(type: 'string', format: 'email', maxLength: 255, example: 'jane@example.com'),
                    'password' => new OA\Schema(type: 'string', format: 'password', example: 'Password123!'),
                    'password_confirmation' => new OA\Schema(type: 'string', format: 'password', example: 'Password123!'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Registration successful.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 201),
                        'message' => new OA\Schema(type: 'string', example: 'Registration successful.'),
                        'data' => new OA\Schema(ref: '#/components/schemas/User'),
                        'meta' => new OA\Schema(type: 'object', example: []),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function register(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $this->authService->register($validated);

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user->load('roles'),
            message: 'Registration successful.',
            statusCode: 201,
        );
    }

    #[OA\Operation\Post(
        path: '/api/auth/login',
        operationId: 'authLogin',
        tags: ['Auth'],
        summary: 'Log in',
        description: 'Authenticates the user and starts a Sanctum SPA session. Throttled to 5 attempts per minute per email and IP.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['email', 'password', 'recaptcha_token'],
                properties: [
                    'email' => new OA\Schema(type: 'string', format: 'email', example: 'jane@example.com'),
                    'password' => new OA\Schema(type: 'string', format: 'password', example: 'Password123!'),
                    'recaptcha_token' => new OA\Schema(type: 'string', example: 'recaptcha-token'),
                    'remember' => new OA\Schema(type: 'boolean', example: false),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged in successfully.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 200),
                        'message' => new OA\Schema(type: 'string', example: 'Logged in successfully.'),
                        'data' => new OA\Schema(ref: '#/components/schemas/User'),
                        'meta' => new OA\Schema(type: 'object', example: []),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid credentials.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 429,
                description: 'Too many login attempts.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function login(Request $request): SuccessResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'recaptcha_token' => ['required', new Recaptcha('contact')],
        ]);

        $user = $this->authService->login(
            $credentials,
            $request->boolean('remember'),
            $request->ip(),
        );

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user->load('roles'),
            message: 'Logged in successfully.',
        );
    }

    #[OA\Operation\Post(
        path: '/api/auth/logout',
        operationId: 'authLogout',
        tags: ['Auth'],
        summary: 'Log out',
        description: 'Logs the user out and invalidates the current session.',
        security: [new OA\Security\Requirement(scheme: 'sanctum')],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged out successfully.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 200),
                        'message' => new OA\Schema(type: 'string', example: 'Logged out successfully.'),
                        'data' => new OA\Schema(type: 'object', nullable: true, example: null),
                        'meta' => new OA\Schema(type: 'object', example: []),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function logout(Request $request): SuccessResponse
    {
        $this->authService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return SuccessResponse::make(message: 'Logged out successfully.');
    }

    #[OA\Operation\Get(
        path: '/api/auth/current-user',
        operationId: 'authCurrentUser',
        tags: ['Auth'],
        summary: 'Get the authenticated user',
        description: 'Returns the authenticated user together with their roles.',
        security: [new OA\Security\Requirement(scheme: 'sanctum')],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User retrieved successfully.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 200),
                        'message' => new OA\Schema(type: 'string', example: 'User retrieved successfully.'),
                        'data' => new OA\Schema(ref: '#/components/schemas/User'),
                        'meta' => new OA\Schema(type: 'object', example: []),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function currentUser(Request $request): SuccessResponse
    {
        return SuccessResponse::make(
            data: $request->user()->load('roles'),
            message: 'User retrieved successfully.',
        );
    }
}
