<?php

namespace App\Modules\Universal\FormManagement\Models;

use App\Concerns\HasReviews;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\Universal\FormManagement\Enums\SubmissionStatus;
use App\Modules\Universal\FormManagement\Notifications\FormSubmissionNotification;
use App\Modules\Universal\FormManagement\Policies\FormSubmissionPolicy;
use App\Support\Anonymous;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

#[UsePolicy(FormSubmissionPolicy::class)]
class FormSubmission extends Model
{
    use HasFactory, SoftDeletes, HasUuids, HasStatusTracking, HasReviews;

    protected $guarded = [];

    protected $casts = [
        'status'       => SubmissionStatus::class,
        'submitted_at' => 'datetime',
        'created_at'   => 'datetime:Y-m-d H:i:s',
        'updated_at'   => 'datetime:Y-m-d H:i:s',
        'metadata'     => 'array',
        'context'      => 'array',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the form that owns the submission.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Form, FormSubmission>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /**
     * Get the user that owns the submission.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, FormSubmission>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Get the responses for the submission.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<FormResponse, FormSubmission>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(FormResponse::class, 'form_submission_id');
    }

    /**
     * Store basic metadata for the submission.
     */
    public function storeMetadata(array $additionalMetadata = []): void
    {
        $metadata = [
            // Basic metadata
        ];
    
        // Add any additional metadata
        if (!empty($additionalMetadata)) {
            $metadata = array_merge($metadata, $additionalMetadata);
        }
    
        $this->updateQuietly(['metadata' => $metadata]);
    }

    /**
     * Store browser and environment context.
     */
    public function storeContext(array $additionalContext = []): void
    {
        $context = [
            'host' => request()->getHost(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'referrer' => request()->header('referer'),
            'page_url' => request()->fullUrl(),
            'submitted_at' => now()->toISOString(),
        ];

        // Remove null values to keep it clean
        $context = array_filter($context, function($value) {
            return $value !== null;
        });

        // Add any additional context
        if (!empty($additionalContext)) {
            $context = array_merge($context, $additionalContext);
        }

        $this->updateQuietly(['context' => $context]);
    }

    /**
     * Generate a unique reference number.
     */
    public static function generateReferenceCode(): string
    {
        return 'SUB-' . strtoupper(uniqid()) . '-' . now()->format('Ymd');
    }

    /**
     * Get how many days old this submission is.
     */
    public function getAgeInDays(): int
    {
        return Carbon::parse($this->submitted_at)->diffInDays();
    }

    /**
     * Scope for filtering by submission age.
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $days
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOlderThan($query, int $days)
    {
        return $query->where('submitted_at', '<', now()->subDays($days));
    }

    /**
     * Send email notification for this form submission if enabled.
     * 
     * @return void
     */
    public function sendNotificationIfEnabled(): void
    {
        // Load necessary relationships if not already loaded
        if (!$this->relationLoaded('form')) {
            $this->load('form.creator');
        } elseif (!$this->form->relationLoaded('creator')) {
            $this->form->load('creator');
        }

        if (!$this->relationLoaded('applicant')) {
            $this->load('applicant');
        }

        // Only send if form has email notifications enabled
        if (!$this->form->send_email_notification) {
            return;
        }

        $notifiable = null;
        
        // First, try to get the applicant (registered user who submitted)
        if ($this->applicant) {
            $notifiable = $this->applicant;
        } else {
            // For anonymous submissions, look for an email value in the responses
            if (!$this->relationLoaded('responses')) {
                $this->load('responses.field');
            }

            $emailFieldValue = null;
            $nameFieldValue  = 'Form Submitter';

            foreach ($this->responses as $response) {
                $fieldName = $response->field?->name ?? '';
                if (str_contains($fieldName, 'email') && filter_var($response->value, FILTER_VALIDATE_EMAIL)) {
                    $emailFieldValue = $response->value;
                }
                if (str_contains($fieldName, 'name') && $response->value) {
                    $nameFieldValue = $response->value;
                }
            }

            if ($emailFieldValue) {
                $notifiable = new Anonymous(email: $emailFieldValue, name: $nameFieldValue);
            }
        }
        
        // Send notification if we have a valid notifiable recipient
        if ($notifiable) {
            Notification::send($notifiable, new FormSubmissionNotification($this->form, $this));
        }
    }
}
