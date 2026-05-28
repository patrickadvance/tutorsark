<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class TransportEnrollmentStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly TransportEnrollment $enrollment,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        $status   = TransportEnrollmentStatus::from($this->enrollment->status);
        $type     = match ($status) {
            TransportEnrollmentStatus::CONFIRMED => NotificationType::SUCCESS,
            TransportEnrollmentStatus::CANCELLED => NotificationType::WARNING,
            default                              => NotificationType::INFO,
        };

        $routeName = $this->enrollment->schedule?->transportRoute?->name ?? 'Transport schedule';

        $title = match ($status) {
            TransportEnrollmentStatus::CONFIRMED => 'Transport Enrollment Confirmed',
            TransportEnrollmentStatus::CANCELLED => 'Transport Enrollment Cancelled',
            default                              => 'Transport Enrollment Updated',
        };

        $message = match ($status) {
            TransportEnrollmentStatus::CONFIRMED => "Your enrollment in {$routeName} has been confirmed.",
            TransportEnrollmentStatus::CANCELLED => "Your enrollment in {$routeName} has been cancelled.",
            default                              => "Your enrollment status in {$routeName} has been updated to {$status->label()}.",
        };

        return [
            'title'      => $title,
            'message'    => $message,
            'type'       => $type->value,
            'action_url' => null,
            'tags'       => ['transport'],
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
