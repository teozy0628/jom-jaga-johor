<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    /**
     * List authenticated user's in-app notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->with('complaint:id,complaint_no,status')
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'ok',
            'unread_count' => $user->notifications()->where('is_read', false)->count(),
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 403);
        }

        $notification->markAsRead();

        return response()->json([
            'status' => 'ok',
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        return response()->json([
            'status' => 'ok',
            'message' => 'All notifications marked as read.',
        ]);
    }

    /**
     * Register or refresh an Expo Push Token for background lock-screen notifications.
     */
    public function registerPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:191', 'regex:/^(ExponentPushToken|ExpoPushToken)\[.+\]$/'],
            'platform' => ['nullable', 'string', 'max:30'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $token = PushToken::updateOrCreate(
            ['expo_push_token' => $validated['expo_push_token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'] ?? null,
                'device_name' => $validated['device_name'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'status' => 'ok',
            'message' => 'Push notification token registered.',
            'data' => [
                'id' => $token->id,
                'expo_push_token' => $token->expo_push_token,
            ],
        ]);
    }

    /**
     * Remove a push token when logging out from a mobile device.
     */
    public function unregisterPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:191'],
        ]);

        $request->user()->pushTokens()
            ->where('expo_push_token', $validated['expo_push_token'])
            ->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Push notification token removed.',
        ]);
    }
}
