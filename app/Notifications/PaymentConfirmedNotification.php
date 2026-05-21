<?php

namespace App\Notifications;

use App\Modules\School\PaymentManagement\Models\Payment;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Payment $payment,
        public readonly ?School $school = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school     = $this->school ?? tenant();
        $schoolName = $school?->name ?? config('app.name');
        $paidAt     = $this->payment->paid_at->format('d F Y, g:i A');
        $amount     = number_format((float) $this->payment->amount, 2);

        $mail = (new MailMessage)
            ->subject("Payment Confirmed – {$schoolName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your payment of **₦{$amount}** has been confirmed by **{$schoolName}**.")
            ->line("**Receipt No.:** {$this->payment->receipt_number}")
            ->line("**Payment Date:** {$paidAt}")
            ->line("**Channel:** {$this->payment->channel->label()}");

        if ($this->payment->reference_number) {
            $mail->line("**Reference:** {$this->payment->reference_number}");
        }

        return $mail
            ->line('Please keep your receipt number for future reference.')
            ->line('For any questions, contact the school bursary.')
            ->salutation("Regards,\n{$schoolName}");
    }
}
