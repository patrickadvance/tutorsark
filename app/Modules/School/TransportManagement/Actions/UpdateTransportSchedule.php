<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\TransportManagement\Models\TransportSchedule;

class UpdateTransportSchedule
{
    public function handle(TransportSchedule $schedule, array $data): TransportSchedule
    {
        $prices = $data['prices'] ?? null;
        unset($data['prices']);

        $schedule->update($data);

        if ($prices !== null) {
            $this->syncPrices($schedule, $prices);
        }

        return $schedule;
    }

    private function syncPrices(TransportSchedule $schedule, array $prices): void
    {
        foreach ($prices as $scheduleType => $amount) {
            if ($amount === null || $amount === '') {
                // Remove price entry if cleared
                $schedule->prices()->where('schedule_type', $scheduleType)->delete();
                continue;
            }

            $schedule->prices()->updateOrCreate(
                ['schedule_type' => $scheduleType],
                ['amount' => (float) $amount, 'is_active' => true],
            );
        }
    }
}
