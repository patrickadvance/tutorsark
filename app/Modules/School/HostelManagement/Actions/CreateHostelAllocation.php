<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Models\HostelAllocation;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateHostelAllocation
{
    public function handle(HostelRoom $hostelRoom, array $data): HostelAllocation
    {
        return DB::transaction(function () use ($hostelRoom, $data) {
            if ($hostelRoom->capacity > 0) {
                $activeCount = $hostelRoom->allocations()
                    ->where('status', HostelAllocationStatus::ACTIVE->value)
                    ->lockForUpdate()
                    ->pluck('id')->count();

                if ($activeCount >= $hostelRoom->capacity) {
                    throw ValidationException::withMessages([
                        'user_id' => "This room is at full capacity ({$hostelRoom->capacity} beds).",
                    ]);
                }
            }

            HostelAllocation::query()
                ->where('school_id', $hostelRoom->school_id)
                ->where('academic_session_id', $data['academic_session_id'])
                ->where('user_id', $data['user_id'])
                ->where('status', HostelAllocationStatus::ACTIVE->value)
                ->lockForUpdate()
                ->get()
                ->each(function (HostelAllocation $previous): void {
                    $previous->changeStatus(HostelAllocationStatus::CHECKED_OUT->value, Auth::user());
                    $previous->update(['checked_out_at' => now()]);
                    $previous->delete();
                });

            return $hostelRoom->allocations()->create([
                'school_id' => $hostelRoom->school_id,
                'user_id' => $data['user_id'],
                'academic_session_id' => $data['academic_session_id'],
                'term_id' => $data['term_id'] ?? null,
                'bed_number' => $data['bed_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'allocated_by' => Auth::id(),
                'allocated_at' => now(),
                'status' => HostelAllocationStatus::ACTIVE->value,
                'status_by' => Auth::id(),
                'status_at' => now(),
            ]);
        });
    }
}
