<?php

namespace App\Modules\School\TransportManagement\Actions;

use App\Modules\School\FinanceManagement\Enums\InvoiceItemCategory;
use App\Modules\School\FinanceManagement\Enums\InvoiceType;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTransportEnrollment
{
    public function handle(TransportSchedule $schedule, array $data): TransportEnrollment
    {
        return DB::transaction(function () use ($schedule, $data) {
            // ── Capacity check (atomic inside transaction) ───────────────────────
            $schedule->loadMissing('vehicle');

            if ($schedule->vehicle?->seat_capacity > 0) {
                $activeCount = $schedule->enrollments()
                    ->whereNotIn('status', [TransportEnrollmentStatus::CANCELLED->value])
                    ->lockForUpdate()
                    ->count();

                if ($activeCount >= $schedule->vehicle->seat_capacity) {
                    throw ValidationException::withMessages([
                        'user_id' => "This schedule is at full capacity ({$schedule->vehicle->seat_capacity} seats).",
                    ]);
                }
            }

            // Build address snapshot from the user's primary address
            $addressSnapshot = null;
            $user = User::with(['addresses' => fn ($q) => $q->where('is_primary', true)->limit(1)])
                ->find($data['user_id']);
            $primaryAddress = $user?->addresses->first();
            if ($primaryAddress) {
                $addressSnapshot = [
                    'address'     => $primaryAddress->address,
                    'city'        => $primaryAddress->city,
                    'state'       => $primaryAddress->state,
                    'country'     => $primaryAddress->country,
                    'postal_code' => $primaryAddress->postal_code,
                    'latitude'    => $primaryAddress->latitude,
                    'longitude'   => $primaryAddress->longitude,
                ];
            }

            // Determine amount from schedule price for this type
            $price = $schedule->prices->first(
                fn ($p) => $p->schedule_type->value === $data['schedule_type']
            );
            $amount = $price?->amount ?? 0;

            /** @var TransportEnrollment $enrollment */
            $enrollment = $schedule->enrollments()->create([
                'school_id'      => tenant('id'),
                'user_id'        => $data['user_id'],
                'schedule_type'  => $data['schedule_type'],
                'pickup_address' => $addressSnapshot,
                'amount'         => $amount,
                'enrolled_by'    => Auth::id(),
                'status'         => TransportEnrollmentStatus::PENDING->value,
                'status_by'      => Auth::id(),
                'status_at'      => now(),
                'is_active'      => false,
                'notes'          => $data['notes'] ?? null,
            ]);

            // Build invoice title from route name + schedule type
            $routeName    = $schedule->transportRoute?->name ?? 'Transport';
            $scheduleType = ucwords(str_replace('_', ' ', $data['schedule_type']));
            $itemTitle    = "{$routeName} — {$scheduleType}";

            $invoice = Invoice::create([
                'school_id'           => tenant('id'),
                'type'                => InvoiceType::TRANSPORT->value,
                'user_id'             => $data['user_id'],
                'academic_session_id' => $schedule->academic_session_id,
                'term_id'             => $schedule->term_id,
                'subtotal'            => $amount,
                'discount_total'      => 0,
                'total'               => $amount,
                'balance'             => $amount,
                'status'              => 'pending',
                'due_date'            => $data['due_date'] ?? null,
            ]);

            $invoice->invoiceItems()->create([
                'school_id'       => tenant('id'),
                'itemable_type'   => 'transport_enrollment',
                'itemable_id'     => $enrollment->id,
                'title'           => $itemTitle,
                'category'        => InvoiceItemCategory::TRANSPORT->value,
                'quantity'        => 1,
                'unit_amount'     => $amount,
                'total_amount'    => $amount,
                'discount_amount' => 0,
            ]);

            return $enrollment;
        });
    }
}

