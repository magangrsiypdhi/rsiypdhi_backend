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

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function register(Request $request): SuccessResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('rs_user', 'user_name')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $this->authService->register($validated, $request->ip(), $request->userAgent());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $user->load('group');

        $data = $user->attributesToArray();
        $data['id'] = $user->user_id;
        $data['username'] = $user->user_name;
        $data['groups'] = $user->group ? [[
            'id' => $user->group->group_id,
            'name' => $user->group->group_name,
            'description' => $user->group->group_name,
            'modiby' => $user->group->modiby,
            'modidate' => $user->group->modidate,
        ]] : [];

        return SuccessResponse::make(
            data: $data,
            message: 'Registration successful.',
            statusCode: 201,
        );
    }

    public function login(Request $request): SuccessResponse
    {
        $credentials = $request->validate([
            'user_id' => ['required', 'string'],
            'password' => ['required', 'string'],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        $user = $this->authService->login(
            $credentials,
            $request->ip(),
            $request->userAgent(),
        );

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->load('group');

        $data = $user->attributesToArray();
        $data['id'] = $user->user_id;
        $data['username'] = $user->user_name;
        $data['groups'] = $user->group ? [[
            'id' => $user->group->group_id,
            'name' => $user->group->group_name,
            'description' => $user->group->group_name,
            'modiby' => $user->group->modiby,
            'modidate' => $user->group->modidate,
        ]] : [];

        return SuccessResponse::make(
            data: $data,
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