<?php

namespace App\Http\Middleware;

use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnforceDemoLimits
{
    private const CREATION_ROUTES = [
        'programs.store',
        'classes.store',
        'students.store',
        'students.import',
        'tutors.store',
        'attendances.store',
        'tuitions.store',
        'tuitions.generate',
        'certificates.store',
    ];

    /**
     * Enforce visitor creation limits and protect seeded demo accounts when DEMO_MODE=true.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo_mode')) {
            return $next($request);
        }

        // Throttled background cleanup (runs at most once every 5 minutes)
        if (Cache::add('demo_cleanup_lock', true, now()->addMinutes(5))) {
            try {
                Artisan::call('demo:cleanup');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $routeName = $request->route()?->getName();

        // Protect seeded demo accounts from password changes or deletion
        if ($this->targetsSeededAccount($request, $routeName)) {
            return back()->with('error', __('app.demo_protected_account'));
        }

        if (! in_array($routeName, self::CREATION_ROUTES, true)) {
            return $next($request);
        }

        $ttlMinutes = max(1, (int) config('app.demo_ttl_minutes', 30));
        $cacheKey = 'demo_created:' . sha1(($request->ip() ?? '127.0.0.1') . '|' . ($request->userAgent() ?? 'cli'));
        $currentCount = max(
            (int) $request->session()->get('demo_created_count', 0),
            (int) Cache::get($cacheKey, 0)
        );

        if ($currentCount >= 1) {
            return back()->with('error', __('app.demo_limit_reached'));
        }

        $response = $next($request);

        if ($response->isRedirection() && ! $request->session()->has('errors')) {
            $newCount = $currentCount + 1;
            $request->session()->put('demo_created_count', $newCount);
            Cache::put($cacheKey, $newCount, now()->addMinutes($ttlMinutes));
        }

        return $response;
    }

    private function targetsSeededAccount(Request $request, ?string $routeName): bool
    {
        if (in_array($routeName, ['students.reset-password', 'students.destroy'], true)) {
            $student = $request->route('student');

            return $student instanceof Student && (bool) $student->is_seeded;
        }

        if (in_array($routeName, ['tutors.update', 'tutors.destroy'], true)) {
            $tutor = $request->route('tutor');

            return $tutor instanceof User && (bool) $tutor->is_seeded;
        }

        return false;
    }
}
