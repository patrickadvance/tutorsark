<?php

namespace App\Concerns;

use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit entry whenever the model is created, updated, deleted or restored.
 *
 * Models may define auditExclude(): list<string> to keep extra attributes out of the trail.
 * Bulk query-builder writes (no model events) are not audited.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::registerModelEvent($event, fn (Model $model) => app(AuditLogger::class)->modelEvent($event, $model));
        }

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $model) => app(AuditLogger::class)->record(
                event: str(class_basename($model))->snake().'.restored',
                auditable: $model,
                schoolId: $model->getAttribute('school_id'),
            ));
        }
    }
}
