<?php

namespace App\Modules\Universal\SupportManagement\Notifications;

use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly SupportTicket $ticket,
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

        $ticketUrl = $baseUrl . '/support/tickets/' . $this->ticket->uuid;

        return (new MailMessage)
            ->subject("[{$schoolName}] Support ticket received: {$this->ticket->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your support ticket has been received and will be reviewed by our team shortly.")
            ->line("**Ticket:** {$this->ticket->title}")
            ->line("**Priority:** {$this->ticket->priority->label()}")
            ->line("**Reference:** #{$this->ticket->uuid}")
            ->action('View Your Ticket', $ticketUrl)
            ->line("We'll notify you by email when a staff member replies (you can turn this off from the ticket page).")
            ->salutation("— {$schoolName} Support Team");
    }
}
