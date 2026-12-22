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
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    #[OA\Post(
        path: '/api/auth/register',
        operationId: 'authRegister',
        tags: ['Auth'],
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['username', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'username', type: 'string', maxLength: 255, example: 'johndoe'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Registration successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 201),
                        new OA\Property(property: 'message', type: 'string', example: 'Registration successful.'),
                        new OA\Property(property: 'data', type: 'object', description: 'Registered user record'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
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
            data: $user,
            message: 'Registration successful.',
            statusCode: 201,
        );
    }

    #[OA\Post(
        path: '/api/auth/login',
        operationId: 'authLogin',
        tags: ['Auth'],
        summary: 'Log in',
        description: 'Authenticates the user using `user_id` and password. Requires a valid hCaptcha token unless `LOGIN_WITH_CHAPTCHA=true` is set, which skips the captcha check. On success, a Sanctum SPA session cookie is issued.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['user_id', 'password', 'hcaptcha_token'],
                properties: [
                    new OA\Property(property: 'user_id', type: 'string', example: 'admin'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
                    new OA\Property(property: 'hcaptcha_token', type: 'string', example: '10000000-aaaa-bbbb-cccc-000000000001'),
                    new OA\Property(property: 'remember', type: 'boolean', example: false),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged in successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'Logged in successfully.'),
                        new OA\Property(property: 'data', type: 'object', description: 'Authenticated user payload'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Invalid credentials', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function login(Request $request): SuccessResponse
    {
        $requiresHCaptcha = ! config('services.hcaptcha.skip_login_captcha');

        $credentials = $request->validate([
            'user_id' => ['required', 'string'],
            'password' => ['required', 'string'],
            'hcaptcha_token' => $requiresHCaptcha ? ['required', 'string', new HCaptcha] : ['nullable', 'string'],
        ]);

        $user = $this->authService->login(
            $credentials,
            $request->ip(),
            $request->userAgent(),
        );

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return SuccessResponse::make(
            data: $user,
            message: 'Logged in successfully.',
        );
    }

    #[OA\Post(
        path: '/api/auth/ganti_password',
        operationId: 'authChangePassword',
        tags: ['Auth'],
        summary: 'Change own password',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['password', 'password_confirmation', 'hcaptcha_token'],
                properties: [
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'newpassword123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'newpassword123'),
                    new OA\Property(property: 'hcaptcha_token', type: 'string', example: '10000000-aaaa-bbbb-cccc-000000000001'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password changed successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'Password changed successfully.'),
                        new OA\Property(property: 'data', nullable: true),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function changeOwnPassword(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        $this->authService->changeOwnPassword([
            'user_id' => $request->user()->user_id,
            'password' => $validated['password'],
        ]);

        // LOGOUT VIA BACKEND IS DISABLED FOR NOW, SO LOGOUT VIA FRONTEND
        // $request->session()->invalidate();
        // $request->session()->regenerateToken();
        return SuccessResponse::make(message: 'Password changed successfully.');
    }

    #[OA\Post(
        path: '/api/auth/logout',
        operationId: 'authLogout',
        tags: ['Auth'],
        summary: 'Log out',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged out successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'Logged out successfully.'),
                        new OA\Property(property: 'data', nullable: true),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function logout(Request $request): SuccessResponse
    {
        if ($user = Auth::guard('web')->user()) {
            $this->authService->logout($user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return SuccessResponse::make(message: 'Logged out successfully.');
    }

    #[OA\Get(
        path: '/api/auth/current_user',
        operationId: 'authCurrentUser',
        tags: ['Auth'],
        summary: 'Get current authenticated user',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'status_code', type: 'integer', example: 200),
                        new OA\Property(property: 'message', type: 'string', example: 'User retrieved successfully.'),
                        new OA\Property(property: 'data', type: 'object', description: 'Current user payload'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ],
    )]
    public function getCurrentUser(Request $request): SuccessResponse
    {
        $currentUser = $request->attributes->get('getCurrentUser');

        return SuccessResponse::make(
            data: $currentUser,
            message: 'User retrieved successfully.',
        );
    }
}
