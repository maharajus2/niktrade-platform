<?php

namespace App\Http\Middleware;

use App\Services\StorefrontFeatures;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStorefrontFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $features = app(StorefrontFeatures::class);
        $enabled = match ($feature) {
            'sales' => $features->salesEnabled(),
            'business' => $features->businessEnabled(),
        };

        if ($enabled) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect()->route($feature === 'sales' && $request->routeIs('business.*') ? 'business.catalog' : 'catalog.preview3');
        }

        $message = $feature === 'sales' ? 'Продажи временно отключены. Доступен просмотр каталога.' : 'Портал для бизнеса временно отключён.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        abort(403, $message);
    }
}
