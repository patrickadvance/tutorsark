<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * Writes the audit trail.
 *
 * Entries are written synchronously inside the same request/transaction as the change
 * they describe, so every committed change has its entry (audit-log completeness) and a
 * rolled-back change leaves none. Sensitive attributes are never stored.
 */
class AuditLogger
{
    /**
     * Attributes never written to the trail, on any model.
     *
     * @var list<string>
     */
    public const REDACTED = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'token',
        'created_at',
        'updated_at',
    ];

    /**
     * Record a model lifecycle event (created, updated, deleted, restored).
     */
    public function modelEvent(string $event, Model $model): ?AuditLog
    {
        $excluded = array_merge(self::REDACTED, $model->getHidden(), method_exists($model, 'auditExclude') ? $model->auditExclude() : []);

        [$old, $new] = match ($event) {
            'created' => [null, Arr::except($model->getAttributes(), $excluded)],
            'updated' => [
                Arr::only($model->getOriginal(), array_keys(Arr::except($model->getChanges(), $excluded))),
                Arr::except($model->getChanges(), $excluded),
            ],
            'deleted' => [Arr::except($model->getOriginal(), $excluded), null],
            default => [null, null],
        };

        if ($event === 'updated' && $new === []) {
            return null;
        }

        return $this->record(
            event: Str::snake(class_basename($model)).'.'.$event,
            auditable: $model,
            oldValues: $old,
            newValues: $new,
            schoolId: $model->getAttribute('school_id'),
        );
    }

    /**
     * Record an event.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $event,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $context = [],
        int|string|null $schoolId = null,
        int|string|null $userId = null,
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::query()->create([
            'school_id' => tenancy()->initialized ? tenant('id') : $schoolId,
            'user_id' => $userId ?? Auth::id(),
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'context' => $context ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 509) : null,
            'method' => $request?->method(),
            'url' => $request ? Str::limit($request->fullUrl(), 2045) : null,
            'request_id' => Context::get('request_id'),
        ]);
    }
}
