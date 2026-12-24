<?php

use App\Http\Middleware\EnsureAdministrator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(
            SubstituteBindings::class,
            EnsureAdministrator::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException $error, Request $request) {
            $state = (string) ($error->errorInfo[0] ?? $error->getCode());
            if (! $request->isMethod('GET') && in_array($state, ['23503', '23505', '23514', 'P0001'], true)) {
                $message = 'The record changed or conflicts with linked activity. Reload the details and check the requested change. Nothing was saved.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message, 'errors' => ['record' => [$message]]], 422);
                }

                return back()->withErrors(['record' => $message])->withInput($request->except(['password', 'password_confirmation', '_token']));
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Data is temporarily unavailable. Try again shortly.'], 503);
            }

            return response()->view('errors.database', [], 503);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
