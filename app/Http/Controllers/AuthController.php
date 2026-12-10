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
        $data['roles'] = $user->group ? [[
            'id' => $user->group->group_id,
            'name' => $user->group->group_name,
            'slug' => $user->group->group_id,
            'description' => $user->group->group_name,
            'created_at' => null,
            'updated_at' => null,
        ]] : [];
        $data['group'] = $user->group;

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
            $request->boolean('remember'),
            $request->ip(),
            $request->userAgent(),
        );

        $request->session()->regenerate();

        $user->load('group');

        $data = $user->attributesToArray();
        $data['id'] = $user->user_id;
        $data['username'] = $user->user_name;
        $data['roles'] = $user->group ? [[
            'id' => $user->group->group_id,
            'name' => $user->group->group_name,
            'slug' => $user->group->group_id,
            'description' => $user->group->group_name,
            'created_at' => null,
            'updated_at' => null,
        ]] : [];
        $data['group'] = $user->group;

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

        // // LOGOUT VIA FRONTEND
        // $request->session()->invalidate();
        // $request->session()->regenerateToken();

        return SuccessResponse::make(message: 'Password changed successfully.');
    }

    public function logout(Request $request): SuccessResponse
    {
        $this->authService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return SuccessResponse::make(message: 'Logged out successfully.');
    }

    public function getCurrentUser(Request $request): SuccessResponse
    {
        return SuccessResponse::make(
            data: $request->attributes->get('currentUser'),
            message: 'User retrieved successfully.',
        );
    }
}
