<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every 4xx from api/* is {"message": ...} only,
        // with no debug keys even when APP_DEBUG=true. Validation errors (422)
        // are not HTTP exceptions and keep Laravel's {"message", "errors"} shape.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = match (true) {
                // Laravel wraps a failed route-model binding in a NotFoundHttpException.
                $e->getPrevious() instanceof ModelNotFoundException => 'Employee not found.',
                $status === 404 => 'Not found.',
                default => $e->getMessage() ?: (Response::$statusTexts[$status] ?? 'Error'),
            };

            return response()->json(['message' => $message], $status, $e->getHeaders());
        });
    })->create();
