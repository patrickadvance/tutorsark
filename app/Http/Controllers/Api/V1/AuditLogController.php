<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only access to the current school's audit trail.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AuditLog::class);

        $request->validate([
            'event' => ['sometimes', 'string', 'max:64'],
            'user_id' => ['sometimes', 'integer'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
        ]);

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->query('event'), fn ($query, string $event) => $query->where('event', 'like', str_replace('*', '%', $event)))
            ->when($request->query('user_id'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($request->query('from'), fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($request->query('to'), fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->latest('id')
            ->paginate(min((int) $request->query('per_page', 50), 200));

        return AuditLogResource::collection($logs);
    }
}
