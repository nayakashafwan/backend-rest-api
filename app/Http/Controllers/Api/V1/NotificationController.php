<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;

class NotificationController extends Controller
{
    public function index(HttpRequest $request)
    {
        $query = $request->user()->notifications();

        if ($request->boolean('unread_only')) {
            $query = $request->user()->unreadNotifications();
        }

        $notifications = $query->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated($notifications);
    }

    public function markAsRead(HttpRequest $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            return ApiResponse::error('Notifikasi tidak ditemukan.', ApiErrorCode::NOT_FOUND, [], 404);
        }

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return ApiResponse::success($notification->fresh());
    }
}