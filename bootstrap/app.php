<?php

use App\Exceptions\AllocationRunException;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsFan;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'fan' => EnsureUserIsFan::class,
            'webhook.signature' => VerifyWebhookSignature::class,
        ]);

        $middleware->preventRequestForgery(except: [
            'webhooks/payments',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => ! $request->header('X-Inertia') && (
                $request->is('api/*')
                || $request->is('admin/*')
                || $request->is('webhooks/*')
                || $request->is('my-contributions')
                || $request->expectsJson()
            ),
        );

        $exceptions->render(function (AllocationRunException $exception, Request $request) {
            if ($request->header('X-Inertia')) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => $exception->getMessage(),
                ]);

                return back();
            }

            if ($request->is('admin/*') || $request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }
        });
    })->create();
