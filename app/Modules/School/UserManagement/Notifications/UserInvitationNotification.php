<?php

namespace App\Modules\School\UserManagement\Notifications;

use App\Modules\School\UserManagement\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected UserInvitation $invitation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school     = tenant();
        $schoolName = $school->name ?? config('school.name');

        $domain   = $school->domains()->first();
        $baseUrl  = $domain
            ? (config('app.secure') ? 'https://' : 'http://') . $domain->domain
            : config('app.url');

        $invitationUrl = $baseUrl . '/invitations/' . $this->invitation->token;
        $inviterName   = $this->invitation->inviter?->name ?? $schoolName;
        $greeting      = $this->invitation->name
            ? 'Hello ' . $this->invitation->name . '!'
            : 'Hello!';

        $message = (new MailMessage)
            ->subject('You have been invited to join ' . $schoolName)
            ->greeting($greeting)
            ->line($inviterName . ' has invited you to join **' . $schoolName . '**.')
            ->line('Click the button below to view and respond to your invitation.');

        if ($this->invitation->message) {
            $message->line('**Message from ' . $inviterName . ':** ' . $this->invitation->message);
        }

        $message
            ->action('View Invitation', $invitationUrl)
            ->line('This invitation will expire on ' . $this->invitation->expires_at?->format('F j, Y') . '.')
            ->line('If you did not expect this invitation, you can safely ignore this email.')
            ->salutation('Best regards, ' . $schoolName . ' Team');

        return $message;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invitation_id' => $this->invitation->id,
            'school_id'     => $this->invitation->school_id,
        ];
    }
}
