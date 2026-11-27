<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\AuthService;
use App\Rules\HCaptcha;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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
        description: 'Creates a user with the default `perawat` group and starts an authenticated session.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['username', 'password', 'password_confirmation'],
                properties: [
                    'username' => new OA\Schema(type: 'string', maxLength: 255, example: 'jane'),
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
            'username' => ['required', 'string', 'max:255', Rule::unique('rs_user', 'user_name')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $this->authService->register($validated, $request->ip(), $request->userAgent());

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user->load('group'),
            message: 'Registration successful.',
            statusCode: 201,
        );
    }

    #[OA\Operation\Post(
        path: '/api/auth/login',
        operationId: 'authLogin',
        tags: ['Auth'],
        summary: 'Log in',
        description: 'Authenticates the user with a username and password and starts a Sanctum SPA session. The account is locked after 3 failed attempts.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['username', 'password', 'hcaptcha_token'],
                properties: [
                    'username' => new OA\Schema(type: 'string', example: 'jane'),
                    'password' => new OA\Schema(type: 'string', format: 'password', example: 'Password123!'),
                    'hcaptcha_token' => new OA\Schema(type: 'string', example: 'hcaptcha-token'),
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
                response: 423,
                description: 'Account locked after too many failed login attempts.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function login(Request $request): SuccessResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        $user = $this->authService->login(
            $credentials,
            $request->boolean('remember'),
            $request->ip(),
            $request->userAgent(),
        );

        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user->load('group'),
            message: 'Logged in successfully.',
        );
    }

    #[OA\Operation\Post(
        path: '/api/auth/change-password',
        operationId: 'authChangePassword',
        tags: ['Auth'],
        summary: 'Change password',
        description: 'Changes the password for the given username without requiring approval. The username column is unique, so it identifies a single user.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['username', 'password', 'password_confirmation', 'hcaptcha_token'],
                properties: [
                    'username' => new OA\Schema(type: 'string', example: 'jane'),
                    'password' => new OA\Schema(type: 'string', format: 'password', example: 'NewPassword123!'),
                    'password_confirmation' => new OA\Schema(type: 'string', format: 'password', example: 'NewPassword123!'),
                    'hcaptcha_token' => new OA\Schema(type: 'string', example: 'hcaptcha-token'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password changed successfully.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 200),
                        'message' => new OA\Schema(type: 'string', example: 'Password changed successfully.'),
                        'data' => new OA\Schema(type: 'object', nullable: true, example: null),
                        'meta' => new OA\Schema(type: 'object', example: []),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error or unknown username.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function changePassword(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', Rule::exists('rs_user', 'user_name')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        $this->authService->changePassword($validated);
        $request->session()->invalidate();

        return SuccessResponse::make(message: 'Password changed successfully.');
    }

    #[OA\Operation\Post(
        path: '/api/auth/ganti-password',
        operationId: 'authChangeOwnPassword',
        tags: ['Auth'],
        summary: 'Change the authenticated user password',
        description: 'Changes the password of the currently authenticated user. Passwords previously used by the user are rejected.',
        security: [new OA\Security\Requirement(scheme: 'sanctum')],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['password', 'password_confirmation', 'hcaptcha_token'],
                properties: [
                    'password' => new OA\Schema(type: 'string', format: 'password', example: 'NewPassword123!'),
                    'password_confirmation' => new OA\Schema(type: 'string', format: 'password', example: 'NewPassword123!'),
                    'hcaptcha_token' => new OA\Schema(type: 'string', example: 'hcaptcha-token'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password changed successfully.',
                content: new OA\MediaType\Json(
                    properties: [
                        'ok' => new OA\Schema(type: 'boolean', example: true),
                        'status_code' => new OA\Schema(type: 'integer', example: 200),
                        'message' => new OA\Schema(type: 'string', example: 'Password changed successfully.'),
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
            new OA\Response(
                response: 422,
                description: 'Validation error or password already used.',
                content: new OA\MediaType\Json(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function changeOwnPassword(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        $this->authService->changePassword([
            'username' => $request->user()->user_name,
            'password' => $validated['password'],
        ]);

        return SuccessResponse::make(message: 'Password changed successfully.');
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
        description: 'Returns the authenticated user together with their group.',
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
            data: $request->user()->load('group'),
            message: 'User retrieved successfully.',
        );
    }
}
