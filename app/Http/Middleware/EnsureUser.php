<?php

namespace App\Http\Middleware;

use App\Http\Responses\ErrorResponse;
use App\Http\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUser
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return ErrorResponse::make(
                statusCode: 401,
                message: 'Unauthenticated.',
            )->toResponse($request);
        }

        $currentUser = $this->authService->getCurrentUser($request);
        $request->attributes->set('getCurrentUser', $currentUser);

        return $next($request);
    }
}
