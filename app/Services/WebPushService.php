<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public function isConfigured(): bool
    {
        return ! empty(config('webpush.vapid.public_key'))
            && ! empty(config('webpush.vapid.private_key'));
    }

    /**
     * Send a Web Push notification to all active browser subscriptions of a user.
     * Safely ignores unconfigured VAPID keys and prunes expired subscriptions.
     */
    public function sendToUser(User $user, array $payload): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        try {
            if (PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF')) {
                $cnf = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf';
                if (is_file($cnf)) {
                    putenv("OPENSSL_CONF={$cnf}");
                }
            }

            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('webpush.vapid.subject') ?: 'mailto:admin@example.com',
                    'publicKey' => config('webpush.vapid.public_key'),
                    'privateKey' => config('webpush.vapid.private_key'),
                ],
            ]);

            $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $encodedPayload
                );
            }

            $sentCount = 0;

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $sentCount++;
                    continue;
                }

                if ($report->isSubscriptionExpired()) {
                    $endpoint = $report->getEndpoint();
                    PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete();
                } else {
                    Log::warning('Web Push delivery failed', [
                        'user_id' => $user->id,
                        'reason' => $report->getReason(),
                    ]);
                }
            }

            return $sentCount;
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }
}
