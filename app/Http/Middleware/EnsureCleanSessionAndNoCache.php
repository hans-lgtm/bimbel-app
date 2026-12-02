<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCleanSessionAndNoCache
{
    /**
     * Invalidate stale/inactive authenticated sessions and prevent proxy/CDN caching of HTML responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = $request->user();

            if (! $user || ! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if (! $request->routeIs('login', 'login.attempt')) {
                    return redirect()->route('login');
                }
            }
        }

        $response = $next($request);

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($response->isRedirection() || str_contains($contentType, 'text/html') || $contentType === '') {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
