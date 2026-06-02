<?php

namespace App\Listeners;

use App\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Events\RoleDetachedEvent;

class RecordRoleDetachedAssignment
{
    public function handle(RoleDetachedEvent $event): void
    {
        $schoolId = getPermissionsTeamId();

        foreach ($this->resolveRoleIds($event->rolesOrIds) as $roleId) {
            $query = RoleAssignment::query()
                ->where('role_id', $roleId)
                ->where('model_type', $event->model->getMorphClass())
                ->where('model_id', $event->model->getKey())
                ->where('roleable_type', '=', null)
                ->where('roleable_id', '=', null)
                ->where('end_at', '=', null);

            $this->applySchoolScope($query, $schoolId);

            $query->update([
                'end_at' => now(),
                'ended_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        }
    }

    private function applySchoolScope(Builder $query, mixed $schoolId): void
    {
        if ($schoolId === null) {
            $query->where('school_id', '=', null);

            return;
        }

        $query->where('school_id', $schoolId);
    }

    /**
     * @return array<int, int|string>
     */
    private function resolveRoleIds(mixed $rolesOrIds): array
    {
        $values = match (true) {
            $rolesOrIds instanceof Collection => $rolesOrIds->all(),
            $rolesOrIds instanceof Model => [$rolesOrIds],
            is_array($rolesOrIds) => $rolesOrIds,
            default => [$rolesOrIds],
        };

        return collect($values)
            ->map(function (mixed $item): mixed {
                if ($item instanceof Model) {
                    return $item->getKey();
                }

                return $item;
            })
            ->filter(fn (mixed $value) => is_int($value) || is_string($value))
            ->unique()
            ->values()
            ->all();
    }
}
