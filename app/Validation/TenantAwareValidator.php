<?php

namespace App\Validation;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Validator whose `exists` rule is tenant-aware.
 *
 * While a school (tenant) is active, `exists` lookups are confined to that school:
 *  - tables with a `school_id` column only match the current school's rows, plus shared
 *    platform catalogue rows where `school_id` is null (system grading scales, subjects…);
 *  - `users` only matches members of the current school (via `schoolables`).
 *
 * Without this, a rule such as `exists:academic_students,id` accepts an id belonging to
 * another school, letting a request reference (and with RLS disabled, write against)
 * foreign records. Applying it centrally covers every current and future rule; explicit
 * `->where('school_id', …)` constraints remain valid and simply overlap.
 */
class TenantAwareValidator extends Validator
{
    /** @var array<string, bool> "connection|table" => has tenant column */
    private static array $tenantColumnCache = [];

    protected function getExistCount($connection, $table, $column, $value, $parameters)
    {
        $schoolId = tenancy()->initialized ? tenant('id') : null;

        if ($schoolId === null) {
            return parent::getExistCount($connection, $table, $column, $value, $parameters);
        }

        $tenantCondition = $this->tenantConditionFor($connection, $table, $schoolId);

        if ($tenantCondition === null) {
            return parent::getExistCount($connection, $table, $column, $value, $parameters);
        }

        $verifier = $this->getPresenceVerifier($connection);

        $extra = $this->getExtraConditions(array_values(array_slice($parameters, 2)));

        if ($this->currentRule instanceof Exists) {
            $extra = array_merge($extra, $this->currentRule->queryCallbacks());
        }

        $extra[] = $tenantCondition;

        return is_array($value)
            ? $verifier->getMultiCount($table, $column, $value, $extra)
            : $verifier->getCount($table, $column, $value, null, null, $extra);
    }

    /**
     * The tenant constraint for a table, or null when the table is not tenant-owned.
     */
    private function tenantConditionFor(?string $connection, string $table, int|string $schoolId): ?\Closure
    {
        if ($table === 'users') {
            return fn (Builder $query) => $query->whereExists(fn (Builder $membership) => $membership
                ->selectRaw('1')
                ->from('schoolables')
                ->whereColumn('schoolables.schoolable_id', 'users.id')
                ->where('schoolables.schoolable_type', (new User)->getMorphClass())
                ->where('schoolables.school_id', $schoolId));
        }

        if (! $this->hasTenantColumn($connection, $table)) {
            return null;
        }

        return fn (Builder $query) => $query
            ->where("{$table}.school_id", $schoolId)
            ->orWhereNull("{$table}.school_id");
    }

    private function hasTenantColumn(?string $connection, string $table): bool
    {
        $key = ($connection ?? 'default').'|'.$table;

        return self::$tenantColumnCache[$key] ??= $table !== (new School)->getTable()
            && Schema::connection($connection)->hasColumn($table, 'school_id');
    }
}
