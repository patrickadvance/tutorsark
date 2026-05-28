<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Models\Address;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;

class UpdateTransportEnrollment
{
    public function handle(TransportEnrollment $enrollment, array $data): TransportEnrollment
    {
        $addressSnapshot = $enrollment->pickup_address;

        $hasPickupData = array_key_exists('pickup_address', $data) || array_key_exists('address_id', $data);

        if ($hasPickupData) {
            $raw       = $data['pickup_address'] ?? null;
            $addressId = $data['address_id'] ?? null;

            if (! empty($raw['address'])) {
                // Use lat/lng from form if provided; fall back to saved address lookup
                $lat = isset($raw['latitude'])  && $raw['latitude']  !== null ? (float) $raw['latitude']  : null;
                $lng = isset($raw['longitude']) && $raw['longitude'] !== null ? (float) $raw['longitude'] : null;

                if ($lat === null && $lng === null && $addressId) {
                    $saved = Address::query()->find($addressId);
                    $lat   = $saved?->latitude;
                    $lng   = $saved?->longitude;
                }

                $addressSnapshot = [
                    'address'     => $raw['address'],
                    'city'        => $raw['city']        ?? null,
                    'state'       => $raw['state']       ?? null,
                    'country'     => $raw['country']     ?? null,
                    'postal_code' => $raw['postal_code'] ?? null,
                    'latitude'    => $lat,
                    'longitude'   => $lng,
                ];
            } else {
                $addressSnapshot = null;
            }
        }

        $enrollment->update([
            'pickup_address' => $addressSnapshot,
            'notes'          => array_key_exists('notes', $data) ? $data['notes'] : $enrollment->notes,
        ]);

        return $enrollment->fresh();
    }
}
