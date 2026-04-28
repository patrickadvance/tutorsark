<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatabaseNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DatabaseNotification::class);

        $perPage = $request->input('per_page', 15);
        $filter = $request->input('filter', 'all');
        $search = $request->input('search');
        $tag = $request->input('tag');
        $type = $request->input('type');

        $query = $request->user()->notifications();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($search) {
            $search = strip_tags($search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.title')) LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.message')) LIKE ?", ["%{$search}%"]);
            });
        }

        if ($tag) {
            $query->whereJsonContains('data->tags', $tag);
        }

        if ($type) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.type')) = ?", [$type]);
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * Get unread notifications for the authenticated user.
     */
    public function unread(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        return response()->json(
            $request->user()->unreadNotifications()->paginate($perPage)
        );
    }

    /**
     * Get read notifications for the authenticated user.
     */
    public function read(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        return response()->json(
            $request->user()->readNotifications()->paginate($perPage)
        );
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = DatabaseNotification::findOrFail($id);

        $this->authorize('update', $notification);

        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read',
            'notification' => $notification->fresh(),
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'All notifications marked as read',
        ]);
    }

    /**
     * Delete a specific notification.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = DatabaseNotification::findOrFail($id);

        $this->authorize('delete', $notification);

        $notification->delete();

        return response()->json(['message' => 'Notification deleted']);
    }

    /**
     * Delete all notifications.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $request->user()->notifications()->delete();

        return response()->json(['message' => 'All notifications deleted']);
    }

    /**
     * Get notification statistics.
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'total' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'read' => $user->readNotifications()->count(),
        ]);
    }
}
