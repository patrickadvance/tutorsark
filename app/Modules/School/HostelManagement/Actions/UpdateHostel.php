<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Models\Hostel;

class UpdateHostel
{
    public function handle(Hostel $hostel, array $data): Hostel
    {
        $hostel->update($data);

        return $hostel;
    }
}
