<?php

namespace App\Modules\Universal\SupportManagement\Notifications;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly User $assignedBy,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school     = tenant();
        $schoolName = $school?->name ?? config('app.name');

        $domain  = $school?->domains()->first();
        $baseUrl = $domain
            ? (config('app.secure') ? 'https://' : 'http://') . $domain->domain
            : config('app.url');

        // Staff view ticket URL
        $ticketUrl = $baseUrl . '/support/tickets/' . $this->ticket->uuid;

        return (new MailMessage)
            ->subject("[{$schoolName}] Support ticket assigned to you: {$this->ticket->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**{$this->assignedBy->name}** has assigned a support ticket to you.")
            ->line("**Ticket:** {$this->ticket->title}")
            ->line("**Priority:** {$this->ticket->priority->label()}")
            ->line("**Status:** {$this->ticket->status->label()}")
            ->line("**Submitted by:** {$this->ticket->submitter->name}")
            ->action('View Ticket', $ticketUrl)
            ->salutation("— {$schoolName} Support Team");
    }
}
