<?php

namespace App\Http\Middleware;

use App\Http\Services\AuthService;
use App\Http\Services\DashboardLayoutService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use stdClass;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly AuthService $authService,
        private readonly DashboardLayoutService $dashboardLayoutService,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $sharedUser = function () use ($request): ?stdClass {
            if (! $request->user()) {
                return null;
            }

            return $this->authService->getCurrentUser($request);
        };

        return [
            ...parent::share($request),

            'auth' => [
                'user' => $sharedUser,
            ],

            'menuItems' => function () use ($sharedUser): array {
                $user = $sharedUser();

                if (! $user) {
                    return [];
                }

                return $this->dashboardLayoutService->getMenuListItems($user, 'tree');
            },

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],

            'hcaptcha' => [
                'siteKey' => config('services.hcaptcha.site_key'),
                'skipLoginCaptcha' => (bool) config('services.hcaptcha.skip_login_captcha'),
            ],
        ];
    }
}
