<?php

namespace App\Modules\School\AnnouncementManagement\Jobs;

use App\Enums\SchoolRole;
use App\Models\User;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use App\Notifications\AnnouncementNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class DeliverAnnouncementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly Announcement $announcement,
        public readonly bool $withEmail = false,
    ) {}

    public function handle(): void
    {
        $audience     = $this->announcement->target_audience;
        $notification = new AnnouncementNotification($this->announcement, $this->withEmail);

        $userIds = $this->resolveUserIds($audience);

        User::query()
            ->whereKey($userIds)
            ->select(['id', 'email'])
            ->chunkById(100, function (Collection $users) use ($notification) {
                $users->each(fn (User $user) => $user->notify(clone $notification));
            });
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function resolveUserIds(array $audience): array
    {
        $ids = collect();

        if (in_array('all', $audience)) {
            // Fetch all user IDs in the school (SchoolScope is active inside tenant context)
            $ids = $ids->merge(User::query()->pluck('id'));
        } else {
            foreach ($audience as $group) {
                $ids = $ids->merge($this->idsForGroup($group));
            }
        }

        return $ids->unique()->values()->all();
    }

    private function idsForGroup(string $group): array
    {
        return match ($group) {
            'staff'    => $this->usersWithRoles([
                SchoolRole::STAFF->value,
                SchoolRole::SCHOOL_ADMIN->value,
                SchoolRole::ADMIN->value,
                SchoolRole::BURSAR->value,
                SchoolRole::HOD->value,
                SchoolRole::DIVISION_HEAD->value,
                SchoolRole::CLASS_TEACHER->value,
                SchoolRole::SUBJECT_HEAD->value,
                SchoolRole::SUBJECT_TEACHER->value,
                SchoolRole::ASSISTANT_CLASS_TEACHER->value,
                SchoolRole::LIBRARIAN->value,
                SchoolRole::COUNSELOR->value,
                SchoolRole::SECRETARY->value,
            ]),
            'students' => $this->usersWithRoles([SchoolRole::STUDENT->value]),
            'parents'  => $this->usersWithRoles([SchoolRole::GUARDIAN->value]),
            default    => [],
        };
    }

    private function usersWithRoles(array $roleNames): array
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roleNames))
            ->pluck('id')
            ->all();
    }
}
