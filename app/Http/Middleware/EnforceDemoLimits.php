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
    /**
     * Protect seeded demo accounts and run periodic cleanup when DEMO_MODE=true,
     * without limiting how many records visitors can create.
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

        return $next($request);
    }

    private function targetsSeededAccount(Request $request, ?string $routeName): bool
    {
        if (in_array($routeName, ['students.update', 'students.reset-password', 'students.destroy'], true)) {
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
