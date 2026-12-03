<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

class DatabaseResilience
{
    /**
     * Ensure the default (or given) database connection is ready, retrying up to ~15 seconds
     * on transient cold-start / sleep wake-up errors (e.g. SQLSTATE 2002, 2006).
     */
    public static function ensureConnected(
        ?string $connection = null,
        int $maxAttempts = 12,
        int $baseDelayMs = 500,
        int $maxDelayMs = 1500,
    ): void {
        $targetConnection = $connection ?: config('database.default');
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                DB::connection($targetConnection)->getPdo();

                return;
            } catch (Throwable $e) {
                if ($attempt >= $maxAttempts || ! self::isTransientConnectionError($e)) {
                    throw $e;
                }

                DB::purge($targetConnection);

                $delayMs = min($maxDelayMs, $baseDelayMs * $attempt);
                usleep($delayMs * 1000);
            }
        }
    }

    /**
     * Determine whether an exception represents a transient database wake-up / network error.
     */
    public static function isTransientConnectionError(Throwable $e): bool
    {
        $code = (string) $e->getCode();
        $message = $e->getMessage();

        if (in_array($code, ['2002', '2003', '2006', '2013', '1040'], true)) {
            return true;
        }

        $transientPatterns = [
            '[2002]',
            '[2003]',
            '[2006]',
            '[2013]',
            '[1040]',
            'Connection refused',
            'Connection timed out',
            'Operation timed out',
            'MySQL server has gone away',
            'Lost connection to MySQL server',
            'Temporary failure in name resolution',
            'php_network_getaddresses',
            'No such file or directory',
        ];

        foreach ($transientPatterns as $pattern) {
            if (stripos($message, $pattern) !== false) {
                return true;
            }
        }

        return $e->getPrevious() ? self::isTransientConnectionError($e->getPrevious()) : false;
    }
}
