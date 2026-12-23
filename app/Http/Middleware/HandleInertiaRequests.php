<?php

namespace App\Http\Middleware;

use App\Http\Services\AuthService;
use App\Http\Services\DashboardLayoutService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly AuthService $authService,
        private readonly DashboardLayoutService $dashboardLayoutService,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $sharedUser = function () use ($request): ?array {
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
            'menuItems' => function () use ($request, $sharedUser): array {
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
