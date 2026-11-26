<?php

namespace App\Http\Middleware;

use App\Http\Responses\ErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request only when the authenticated user has one of the roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ErrorResponse::make(
                statusCode: 401,
                message: 'Unauthenticated.',
            )->toResponse($request);
        }

        $hasRole = $user->roles()
            ->whereIn('slug', $roles)
            ->exists();

        if (! $hasRole) {
            return ErrorResponse::make(
                statusCode: 403,
                message: 'Anda tidak memiliki akses.',
            )->toResponse($request);
        }

        return $next($request);
    }
}
