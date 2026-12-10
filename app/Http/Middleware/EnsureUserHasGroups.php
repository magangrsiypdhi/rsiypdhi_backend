<?php

namespace App\Http\Middleware;

use App\Http\Responses\ErrorResponse;
use App\Http\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasGroups
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function handle(Request $request, Closure $next, string ...$groups): Response
    {
        if (! $request->user()) {
            return ErrorResponse::make(
                statusCode: 401,
                message: 'Unauthenticated.',
            )->toResponse($request);
        }

        $currentUser = $this->authService->currentUser($request);
        $userGroupIds = array_map('strval', array_column($currentUser['groups'], 'id'));

        if (! array_intersect($groups, $userGroupIds)) {
            return ErrorResponse::make(
                statusCode: 403,
                message: 'Anda tidak memiliki akses.',
            )->toResponse($request);
        }

        $request->attributes->set('currentUser', $currentUser);

        return $next($request);
    }
}
