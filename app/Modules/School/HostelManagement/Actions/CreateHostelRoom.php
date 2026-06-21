<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelRoom;

class CreateHostelRoom
{
    public function handle(Hostel $hostel, array $data): HostelRoom
    {
        return $hostel->rooms()->create([
            ...$data,
            'school_id' => $hostel->school_id,
        ]);
    }
}
