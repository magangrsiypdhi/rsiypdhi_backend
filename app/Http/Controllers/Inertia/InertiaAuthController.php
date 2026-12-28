<?php

namespace App\Http\Controllers\Inertia;

use App\Exceptions\ServiceException;
use App\Http\Services\AuthService;
use App\Rules\HCaptcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InertiaAuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLogin(): Response
    {
        return Inertia::render('auth/login');
    }

    public function login(Request $request): RedirectResponse
    {
        $requiresHCaptcha = ! config('services.hcaptcha.skip_login_captcha');

        $credentials = $request->validate([
            'user_id' => ['required', 'string'],
            'password' => ['required', 'string'],
            'hcaptcha_token' => $requiresHCaptcha ? ['required', 'string', new HCaptcha] : ['nullable', 'string'],
        ]);

        try {
            $user = $this->authService->login(
                $credentials,
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ServiceException $exception) {
            throw ValidationException::withMessages(
                $exception->errors ?: ['user_id' => [$exception->getMessage()]],
            );
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended('/dashboard/rawat_jalan/pasien/list');
    }

    public function showChangePassword(): Response
    {
        return Inertia::render('auth/ganti-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'hcaptcha_token' => ['required', 'string', new HCaptcha],
        ]);

        try {
            $this->authService->changeOwnPassword([
                'user_id' => $request->user()->user_id,
                'password' => $validated['password'],
            ]);
        } catch (ServiceException $exception) {
            throw ValidationException::withMessages(
                $exception->errors ?: ['password' => [$exception->getMessage()]],
            );
        }

        return redirect('/login')->with('success', 'Password berhasil diubah. Silakan login kembali.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = Auth::guard('web')->user()) {
            $this->authService->logout($user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
