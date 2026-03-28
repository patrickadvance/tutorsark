<?php

namespace App\Modules\School\ResultManagement\Notifications;

use App\Enums\NotificationType;
use App\Modules\School\ResultManagement\Models\StudentResult;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class ResultPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly StudentResult $studentResult,
        public readonly string $studentName,
        public readonly string $className,
        public readonly string $termName,
        public readonly string $sessionName,
        public readonly string $schoolName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pdf      = $this->studentResult->generateReportCard();
        $filename = $this->studentResult->reportCardFilename();

        return (new MailMessage)
            ->subject("Result Published: {$this->studentName} — {$this->termName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The **{$this->termName}** result for **{$this->studentName}** ({$this->className}) in the **{$this->sessionName}** session has been published by **{$this->schoolName}**.")
            ->line('The report card is attached to this email.')
            ->line('If you have any questions, please contact the school directly.')
            ->attachData($pdf, $filename, ['mime' => 'application/pdf']);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'      => 'Result Published',
            'message'    => "The {$this->termName} result for {$this->studentName} ({$this->className}) has been published by {$this->schoolName}.",
            'type'       => NotificationType::SUCCESS->value,
            'tags'       => ['result', 'report-card'],
        ];
    }
}
