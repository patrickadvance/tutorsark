<?php

namespace App\Notifications;

use App\Enums\NotificationTag;
use App\Enums\NotificationType;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AnnouncementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Announcement $announcement,
        public readonly bool $withEmail = false,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if ($this->withEmail && $notifiable->email) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'      => $this->announcement->title,
            'message'    => $this->announcement->body,
            'type'       => $this->notificationType()->value,
            'action_url' => null,
            'tags'       => [NotificationTag::ANNOUNCEMENT->value],
            'actions'    => [],
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->announcement->title)
            ->markdown('emails.announcement', [
                'announcement' => $this->announcement,
                'notifiable'   => $notifiable,
            ]);
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function notificationType(): NotificationType
    {
        return match ($this->announcement->type) {
            'warning' => NotificationType::WARNING,
            'urgent'  => NotificationType::ERROR,
            default   => NotificationType::INFO,
        };
    }
}
