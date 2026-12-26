<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()->appNotifications()->latest('id')->paginate(ApiResponse::perPage());

        return ApiResponse::success($items, 'OK', 200, ['unread_count' => $request->user()->appNotifications()->unread()->count()]);
    }

    public function markRead(Request $request, AppNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return ApiResponse::success(null, 'Marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->appNotifications()->unread()->update(['read_at' => now()]);

        return ApiResponse::success(null, 'All notifications marked as read.');
    }

    public function registerDeviceToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:500'],
            'platform' => ['required', 'in:ANDROID,IOS,WEB'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ]);
        $hash = hash('sha256', $data['token']);
        DeviceToken::updateOrCreate(['token_hash' => $hash], [
            'user_id' => $request->user()->id,
            'token' => $data['token'],
            'platform' => $data['platform'],
            'device_name' => $data['device_name'] ?? null,
            'app_version' => $data['app_version'] ?? null,
            'is_active' => true,
            'last_used_at' => now(),
        ]);

        return ApiResponse::success(null, 'Device token registered.');
    }

    public function removeDeviceToken(Request $request): JsonResponse
    {
        $request->validate(['token' => ['required', 'string', 'max:500']]);
        DeviceToken::where('user_id', $request->user()->id)
            ->where('token_hash', hash('sha256', $request->input('token')))
            ->update(['is_active' => false]);

        return ApiResponse::success(null, 'Device token removed.');
    }
}
