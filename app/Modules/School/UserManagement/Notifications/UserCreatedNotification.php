<?php

namespace App\Modules\School\UserManagement\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The plain text password for the user.
     *
     * @var string
     */
    protected string $password;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $password)
    {
        $this->password = $password;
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
        // Get the current school (tenant)
        $school = tenant();
        $schoolName = $school->name ?? config('school.name');
        
        // Build school-specific login URL
        $domain = $school->domains()->first();
        $loginUrl = $domain 
            ? (config('app.secure') ? 'https://' : 'http://') . $domain->domain . '/login'
            : url('/login');
        
        return (new MailMessage)
            ->subject('Welcome to ' . $schoolName)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Your account has been successfully created on ' . $schoolName . '.')
            ->line('Below are your login credentials:')
            ->line('**Email:** ' . $notifiable->email)
            ->line('**Password:** ' . $this->password)
            ->line('For security reasons, we recommend changing your password after your first login.')
            ->action('Login to Your Account', $loginUrl)
            ->line('If you have any questions or need assistance, please don\'t hesitate to contact our support team.')
            ->salutation('Best regards, ' . $schoolName . ' Team');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Your account has been created successfully.',
        ];
    }
}
