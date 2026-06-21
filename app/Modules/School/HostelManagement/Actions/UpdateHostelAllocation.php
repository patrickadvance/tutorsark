<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Models\HostelAllocation;

class UpdateHostelAllocation
{
    public function handle(HostelAllocation $allocation, array $data): HostelAllocation
    {
        $allocation->update([
            'bed_number' => array_key_exists('bed_number', $data) ? $data['bed_number'] : $allocation->bed_number,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $allocation->notes,
        ]);

        return $allocation->fresh();
    }
}
