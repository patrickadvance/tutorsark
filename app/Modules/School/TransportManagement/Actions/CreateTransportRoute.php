<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\TransportRoute;

class CreateTransportRoute
{
    public function handle(array $data): TransportRoute
    {
        return TransportRoute::create($data);
    }
}
