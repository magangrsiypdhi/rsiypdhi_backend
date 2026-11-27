<?php

namespace App\Http\Middleware;

use App\Http\Responses\ErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request only when the authenticated user belongs to one of the groups.
     */
    public function handle(Request $request, Closure $next, string ...$groups): Response
    {
        $user = $request->user();

        if (! $user) {
            return ErrorResponse::make(
                statusCode: 401,
                message: 'Unauthenticated.',
            )->toResponse($request);
        }

        if (! in_array((string) $user->group_id, $groups, true)) {
            return ErrorResponse::make(
                statusCode: 403,
                message: 'Anda tidak memiliki akses.',
            )->toResponse($request);
        }

        return $next($request);
    }
}
