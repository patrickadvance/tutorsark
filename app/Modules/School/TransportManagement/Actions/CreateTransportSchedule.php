<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\TransportSchedule;

class CreateTransportSchedule
{
    public function handle(array $data): TransportSchedule
    {
        $prices = $data['prices'] ?? [];
        unset($data['prices']);

        $schedule = TransportSchedule::create($data);

        $this->syncPrices($schedule, $prices);

        return $schedule;
    }

    private function syncPrices(TransportSchedule $schedule, array $prices): void
    {
        foreach ($prices as $scheduleType => $amount) {
            if ($amount === null || $amount === '') {
                continue;
            }

            $schedule->prices()->updateOrCreate(
                ['schedule_type' => $scheduleType],
                ['amount' => (float) $amount, 'is_active' => true],
            );
        }
    }
}
