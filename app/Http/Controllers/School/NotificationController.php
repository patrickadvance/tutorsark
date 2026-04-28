<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\DatabaseNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Render the dedicated notifications Inertia page.
     */
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', DatabaseNotification::class);

        $user = $request->user();
        $perPage = 20;
        $filter = $request->input('filter', 'all');
        $search = $request->input('search');
        $tag = $request->input('tag');
        $type = $request->input('type');

        $query = $user->notifications();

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

        $notifications = $query->paginate($perPage)->withQueryString();

        return Inertia::render('Notifications', [
            'notifications' => $notifications,
            'filters' => [
                'filter' => $filter,
                'search' => $search,
                'tag' => $tag,
                'type' => $type,
            ],
            'stats' => [
                'total' => $user->notifications()->count(),
                'unread' => $user->unreadNotifications()->count(),
                'read' => $user->readNotifications()->count(),
            ],
        ]);
    }
}
