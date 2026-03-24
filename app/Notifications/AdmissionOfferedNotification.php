<?php

namespace App\Notifications;

use App\Models\School;
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdmissionOfferedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AdmissionApplication $application,
        public readonly Admission $admission,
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

        $applicantName = trim("{$this->application->first_name} {$this->application->last_name}");
        $className     = $this->admission->academicClass?->name
                            ?? $this->application->schoolClass?->name
                            ?? 'N/A';
        $sessionName   = $this->application->academicSession?->name ?? 'N/A';

        // ── Respond URL ───────────────────────────────────────────────────────
        $respondUrl = null;
        if ($this->admission->acceptance_token) {
            $domain     = $school?->domains()->first();
            $baseUrl    = $domain
                ? (config('app.secure') ? 'https://' : 'http://') . $domain->domain
                : config('app.url');
            $respondUrl = $baseUrl . '/admissions/offers/' . $this->admission->acceptance_token . '/respond';
        }

        // ── Deadline banner ───────────────────────────────────────────────────
        $deadlineBanner = null;
        if ($this->admission->acceptance_deadline) {
            $deadline     = $this->admission->acceptance_deadline;
            $formattedDue = $deadline->format('l, d F Y');
            $daysLeft     = (int) now()->startOfDay()->diffInDays($deadline->startOfDay(), false);

            if ($daysLeft <= 0) {
                $deadlineBanner =
                    '<div style="margin:16px 0;padding:12px 16px;border-left:4px solid #ef4444;'
                    . 'background:#fef2f2;border-radius:4px;font-size:14px;color:#991b1b;">'
                    . '⚠️ <strong>Your response deadline has passed.</strong> '
                    . 'Please contact the school as soon as possible.</div>';
            } elseif ($daysLeft <= 3) {
                $deadlineBanner =
                    '<div style="margin:16px 0;padding:12px 16px;border-left:4px solid #f59e0b;'
                    . 'background:#fffbeb;border-radius:4px;font-size:14px;color:#92400e;">'
                    . '⚠️ <strong>Action required – only ' . $daysLeft . ' day(s) left!</strong> '
                    . 'You must respond by <strong>' . e($formattedDue) . '</strong>.</div>';
            } else {
                $deadlineBanner =
                    '<div style="margin:16px 0;padding:12px 16px;border-left:4px solid #3b82f6;'
                    . 'background:#eff6ff;border-radius:4px;font-size:14px;color:#1e40af;">'
                    . '📅 Please respond by <strong>' . e($formattedDue) . '</strong>'
                    . ' (' . $daysLeft . ' days remaining).</div>';
            }
        }

        // ── Contact lines ─────────────────────────────────────────────────────
        $contactLines = array_values(array_filter([
            $school?->phone   ? "📞 {$school->phone}"  : null,
            $school?->email   ? "✉️ {$school->email}"   : null,
            $school?->address ? "📍 {$school->address}" : null,
        ]));

        return (new MailMessage)
            ->subject("🎉 Admission Offer – {$this->admission->admission_number} | {$schoolName}")
            ->markdown('emails.admission-offered', [
                'applicantName'   => $applicantName,
                'schoolName'      => $schoolName,
                'admissionNumber' => $this->admission->admission_number,
                'referenceCode'   => $this->application->reference_code,
                'className'       => $className,
                'sessionName'     => $sessionName,
                'deadlineBanner'  => $deadlineBanner,
                'notes'           => ! empty($this->admission->notes) ? $this->admission->notes : null,
                'respondUrl'      => $respondUrl,
                'contactLines'    => $contactLines,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'admission_number' => $this->admission->admission_number,
            'reference_code'   => $this->application->reference_code,
            'school_name'      => $this->school?->name ?? config('app.name'),
        ];
    }
}
