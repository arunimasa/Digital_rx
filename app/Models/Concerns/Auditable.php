<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * RX-22: records create / update / delete of a model in audit_logs.
 */
trait Auditable
{
    /** Columns that are never written to the audit log. */
    protected static array $auditExcluded = ['password', 'remember_token', 'created_at', 'updated_at', 'qr_token'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => AuditLog::record('created', $m, null, static::auditClean($m->getAttributes())));

        static::updated(function (Model $m) {
            $new = static::auditClean($m->getChanges());
            if (! $new) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $new);
            AuditLog::record('updated', $m, $old, $new);
        });

        static::deleted(fn (Model $m) => AuditLog::record('deleted', $m, static::auditClean($m->getAttributes()), null));
    }

    protected static function auditClean(array $values): array
    {
        return array_diff_key($values, array_flip(static::$auditExcluded));
    }
}
