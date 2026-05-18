<?php

namespace App\Modules\School\AnnouncementManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AnnouncementManagement\Jobs\DeliverAnnouncementJob;
use App\Modules\School\AnnouncementManagement\Enums\AnnouncementType;
use App\Modules\School\AnnouncementManagement\Http\Requests\StoreAnnouncementRequest;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Announcement::class);

        $announcements = Announcement::query()
            ->with('author:id,name,email')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Announcement $a) => [
                'uuid'            => $a->uuid,
                'title'           => $a->title,
                'body'            => $a->body,
                'type'            => $a->type->value,
                'type_label'      => $a->type->label(),
                'badge_variant'   => $a->type->badgeVariant(),
                'target_audience' => $a->target_audience,
                'audience_label'  => $a->audienceLabel(),
                'published_at'    => $a->published_at?->toDateTimeString(),
                'created_at'      => $a->created_at->toDateTimeString(),
                'author'          => [
                    'name'  => $a->author->name,
                    'email' => $a->author->email,
                ],
            ]);

        return Inertia::render('school/modules/announcement-management/announcements/Index', [
            'announcements' => $announcements,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Announcement::class);

        $recent = Announcement::query()
            ->latest()
            ->limit(10)
            ->get(['uuid', 'title', 'body', 'type', 'target_audience'])
            ->map(fn (Announcement $a) => [
                'uuid'            => $a->uuid,
                'title'           => $a->title,
                'body'            => $a->body,
                'type'            => $a->type->value,
                'target_audience' => $a->target_audience,
            ]);

        return Inertia::render('school/modules/announcement-management/announcements/Create', [
            'recentAnnouncements' => $recent,
        ]);
    }

    public function show(Announcement $announcement): Response
    {
        $this->authorize('view', $announcement);

        $announcement->load('author:id,name,email');

        return Inertia::render('school/modules/announcement-management/announcements/Show', [
            'announcement' => [
                'uuid'            => $announcement->uuid,
                'title'           => $announcement->title,
                'body'            => $announcement->body,
                'type'            => $announcement->type->value,
                'type_label'      => $announcement->type->label(),
                'badge_variant'   => $announcement->type->badgeVariant(),
                'target_audience' => $announcement->target_audience,
                'audience_label'  => $announcement->audienceLabel(),
                'published_at'    => $announcement->published_at?->toDateTimeString(),
                'created_at'      => $announcement->created_at->toDateTimeString(),
                'author'          => [
                    'name'  => $announcement->author->name,
                    'email' => $announcement->author->email,
                ],
            ],
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $announcement = Announcement::create([
            'author_id'       => $request->user()->id,
            'title'           => $data['title'],
            'body'            => $data['body'],
            'type'            => AnnouncementType::from($data['type']),
            'target_audience' => $data['target_audience'],
            'published_at'    => now(),
        ]);

        DeliverAnnouncementJob::dispatch(
            $announcement,
            (bool) ($data['send_email'] ?? false),
        );

        return redirect()
            ->route('school.announcement-management.announcements.show', $announcement)
            ->with('success', 'Announcement sent successfully.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);

        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }
}
