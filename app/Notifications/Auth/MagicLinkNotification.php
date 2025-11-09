<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MagicLinkNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The magic link URL.
     *
     * @var string
     */
    protected $magicLinkUrl;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $magicLinkUrl)
    {
        $this->magicLinkUrl = $magicLinkUrl;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Magic Link for ' . config('app.name'))
            ->greeting('Hello!')
            ->line('You requested a magic link to sign in to your account.')
            ->action('Sign In', $this->magicLinkUrl)
            ->line('This link will expire in 15 minutes for security reasons.')
            ->line('If you did not request this link, please ignore this email.')
            ->salutation('Regards, ' . config('app.name') . ' Team');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'magic_link_url' => $this->magicLinkUrl,
        ];
    }
}