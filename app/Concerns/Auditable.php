<?php

namespace App\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Records create, update and delete operations of the model in the audit log.
 *
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (self $model): void {
            AuditLog::record('created', $model, null, $model->auditableValues($model->getAttributes()));
        });

        static::updated(function (self $model): void {
            $changes = $model->auditableValues($model->getChanges());

            if ($changes === []) {
                return;
            }

            $original = array_intersect_key($model->getOriginal(), $changes);

            AuditLog::record('updated', $model, $model->auditableValues($original), $changes);
        });

        static::deleted(function (self $model): void {
            AuditLog::record('deleted', $model, $model->auditableValues($model->getAttributes()), null);
        });
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }

    /**
     * Remove attributes that must never be written to the audit log.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function auditableValues(array $values): array
    {
        return array_diff_key($values, array_flip([
            'password',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'moodle_session',
            'created_at',
            'updated_at',
        ]));
    }
}
