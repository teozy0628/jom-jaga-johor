<?php

namespace App\Services;

use App\Models\PushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushService
{
    /**
     * Dispatch an Expo push notification to all registered devices for a user.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): int
    {
        if (! config('services.expo.push_enabled', true)) {
            return 0;
        }

        $tokens = PushToken::where('user_id', $userId)->pluck('expo_push_token')->all();
        if (empty($tokens)) {
            return 0;
        }

        $messages = array_map(fn (string $token) => [
            'to' => $token,
            'sound' => 'default',
            'title' => $title,
            'body' => $body,
            'priority' => 'high',
            'channelId' => 'jjj-updates',
            'data' => $data,
        ], $tokens);

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->post(config('services.expo.push_url', 'https://exp.host/--/api/v2/push/send'), $messages);

            if ($response->successful()) {
                $tickets = $response->json('data', []);
                if (is_array($tickets)) {
                    foreach ($tickets as $idx => $ticket) {
                        if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered' && isset($tokens[$idx])) {
                            PushToken::where('expo_push_token', $tokens[$idx])->delete();
                        }
                    }
                }
                return count($messages);
            }

            Log::warning('Expo push delivery returned non-2xx.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Expo push delivery skipped due to network error.', [
                'error' => $e->getMessage(),
            ]);
        }

        return 0;
    }
}
