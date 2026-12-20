<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditLogger::log('created', $model, [], $model->auditValues($model->getAttributes()));
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            AuditLogger::log('updated', $model, $model->auditValues($old), $model->auditValues($changes));
        });

        static::deleted(function ($model) {
            AuditLogger::log('deleted', $model, $model->auditValues($model->getOriginal()), []);
        });
    }

    public function auditValues(array $values): array
    {
        $hidden = array_merge(['password', 'remember_token', 'updated_at'], $this->auditExcluded ?? []);

        return collect($values)->except($hidden)->toArray();
    }

    public function auditLabel(): string
    {
        return $this->audit_label ?? ('#'.$this->getKey());
    }
}
