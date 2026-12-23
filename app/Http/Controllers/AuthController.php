<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\AuthService;
use App\Rules\HCaptcha;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use PhpParser\Node\Scalar;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function getDokter(Request $request)
    {
        $validated = Validator::make($request->query(), [
            "dokter_id" => ['required', 'string']
        ])->validate();

        $service = $this->authService->getDokter(['dokterId' => $validated['dokter_id']]);
        return SuccessResponse::make($service['data'], 'get dokter successful');
    }

    public function getPoliDokter(Request $request): SuccessResponse
    {
        $validated = Validator::make($request->query(), [
            'user_id' => ['nullable', 'string'],
            'aktif' => ['nullable', 'integer', Rule::in([0, 1])],
        ])->validate();

        $service = $this->authService->getPoliDokter([
            'userId' => $validated['user_id'] ?? null,
            'aktif' => $validated['aktif'] ?? null,
        ]);

        return SuccessResponse::make($service['data'], 'get poli dokter successful');
    }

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

    public function getCurrentUser(Request $request): SuccessResponse
    {
        $currentUser = $request->attributes->get('getCurrentUser');

        return SuccessResponse::make(
            data: $currentUser,
            message: 'User retrieved successfully.',
        );
    }
}
