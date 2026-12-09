<?php

use App\Http\Middleware\EnsureStorefrontFeatureEnabled;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['storefront.feature' => EnsureStorefrontFeatureEnabled::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureStorefrontFeatureEnabled::class);
        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->is('business') || $request->is('business/*')) {
                return route('business.home');
            }

            if ($request->is('account') || $request->is('account/*')) {
                return route('customer.login');
            }

            return null;
        });

        $middleware->validateCsrfTokens(except: [
            'telegram/webhook',
        ]);

        $middleware->encryptCookies(except: [
            'niktrade_local_date',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || ($request->is('business/*') && $request->expectsJson()),
        );
    })->create();
