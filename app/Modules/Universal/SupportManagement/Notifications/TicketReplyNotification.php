<?php

namespace App\Modules\Universal\SupportManagement\Notifications;

use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Models\TicketReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly TicketReply $reply,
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

        $ticketUrl = $baseUrl . '/support-management/tickets/' . $this->ticket->uuid;

        return (new MailMessage)
            ->subject("[{$schoolName}] New reply on your support ticket: {$this->ticket->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**{$this->reply->author->name}** has posted a reply on your support ticket:")
            ->line("> **{$this->ticket->title}**")
            ->line(strip_tags(nl2br(e(mb_strimwidth($this->reply->body, 0, 300, '…')))))
            ->action('View Ticket', $ticketUrl)
            ->line('If you no longer wish to receive email notifications for this ticket, you can turn them off from the ticket page.')
            ->salutation("— {$schoolName} Support Team");
    }
}
