<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AnnouncementResource;
use App\Modules\School\AnnouncementManagement\Enums\AnnouncementType;
use App\Modules\School\AnnouncementManagement\Http\Requests\StoreAnnouncementRequest;
use App\Modules\School\AnnouncementManagement\Jobs\DeliverAnnouncementJob;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Communication: school announcements.
 */
class AnnouncementController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Announcement::class);

        return AnnouncementResource::collection(
            Announcement::query()->with('author')->latest('published_at')->paginate(25)
        );
    }

    public function show(Announcement $announcement): AnnouncementResource
    {
        Gate::authorize('view', $announcement);

        return AnnouncementResource::make($announcement->load('author'));
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $data = $request->validated();

        $announcement = Announcement::create([
            'author_id' => $request->user()->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'type' => AnnouncementType::from($data['type']),
            'target_audience' => $data['target_audience'],
            'published_at' => now(),
        ]);

        DeliverAnnouncementJob::dispatch($announcement, (bool) ($data['send_email'] ?? false));

        return AnnouncementResource::make($announcement->load('author'))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
