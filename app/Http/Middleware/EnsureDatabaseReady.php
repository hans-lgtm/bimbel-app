<?php

namespace App\Http\Middleware;

use App\Support\DatabaseResilience;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDatabaseReady
{
    /**
     * Wait briefly for sleeping/waking database services before session or query middleware runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->runningUnitTests()) {
            DatabaseResilience::ensureConnected(config('database.default'));
        }

        return $next($request);
    }
}
