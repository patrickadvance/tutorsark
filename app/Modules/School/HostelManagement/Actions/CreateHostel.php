<?php

namespace App\Modules\School\HostelManagement\Actions;

use App\Modules\School\HostelManagement\Models\Hostel;

class CreateHostel
{
    public function handle(array $data): Hostel
    {
        return Hostel::create([
            ...$data,
            'school_id' => tenant('id'),
        ]);
    }
}
