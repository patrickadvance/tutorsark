<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Models\HostelRoom;

class UpdateHostelRoom
{
    public function handle(HostelRoom $hostelRoom, array $data): HostelRoom
    {
        $hostelRoom->update($data);

        return $hostelRoom;
    }
}
