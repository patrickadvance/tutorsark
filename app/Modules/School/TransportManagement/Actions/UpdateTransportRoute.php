<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\TransportRoute;

class UpdateTransportRoute
{
    public function handle(TransportRoute $transportRoute, array $data): TransportRoute
    {
        $transportRoute->update($data);

        return $transportRoute;
    }
}
