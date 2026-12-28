<?php

use App\Http\Middleware\EnsureUser;
use App\Http\Middleware\EnsureUserHasGroups;
use App\Http\Middleware\EnsureWebUser;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Responses\ErrorResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('webservice/*') ? null : route('login'));
        $middleware->alias([
            'ensureUserMiddleware' => EnsureUser::class,
            'ensureWebUserMiddleware' => EnsureWebUser::class,
            'ensureUserHasGroupMiddleware' => EnsureUserHasGroups::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('webservice/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof HttpResponseException) {
                return $e->getResponse();
            }

            if (! $request->is('webservice/*') && ! $request->expectsJson()) {
                return null;
            }

            return ErrorResponse::from($e)->toResponse($request);
        });
    })->create();
