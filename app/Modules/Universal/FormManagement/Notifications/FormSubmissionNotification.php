<?php

namespace App\Modules\Universal\FormManagement\Notifications;

use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FormSubmissionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $form;
    protected $submission;

    /**
     * Create a new notification instance.
     */
    public function __construct(Form $form, FormSubmission $submission)
    {
        $this->form = $form;
        $this->submission = $submission;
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
        // Get the recipient name - could be from User model or AnonymousNotifiable object
        $recipientName = $notifiable->name ?? 'Form Submitter';

        $trackingUrl = route('school.form-management.submissions.track', [
            'reference_code' => $this->submission->reference_code,
        ]);

        return (new MailMessage)
            ->subject("Form Submission Confirmation: {$this->form->title}")
            ->greeting("Hello {$recipientName}!")
            ->line("Thank you for your submission to the form **{$this->form->title}**.")
            ->line("**Reference Code:** {$this->submission->reference_code}")
            ->line("**Submitted At:** " . $this->submission->submitted_at->format('M d, Y \a\t g:i A'))
            ->line("**Status:** " . $this->submission->status->label())
            ->line('Your submission has been received and is being processed.')
            ->action('Track Your Submission', $trackingUrl)
            ->line('You can also track the status of your submission at any time using the reference code above.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'form_id'        => $this->form->id,
            'form_title'     => $this->form->title,
            'submission_id'  => $this->submission->id,
            'reference_code' => $this->submission->reference_code,
            'submitted_at'   => $this->submission->submitted_at,
            'submitted_by'   => $this->submission->applicant ? $this->submission->applicant->name : 'Anonymous',
        ];
    }
}