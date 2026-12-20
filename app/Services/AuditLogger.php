<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(string $event, Model $model, array $old, array $new): void
    {
        if (! self::shouldLog($model, $old, $new)) {
            return;
        }

        $user = Auth::guard('web')->user();
        $admin = Auth::guard('admin')->user();

        AuditLog::create([
            'tenant_id' => $model->tenant_id ?? app(TenantContext::class)->id(),
            'user_id' => $user?->id ?? $admin?->id,
            'user_name' => $user?->name ?? $admin?->name ?? 'system',
            'event' => $event,
            'auditable_type' => self::typeOf($model),
            'auditable_id' => $model->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'changed_fields' => $new ? array_keys($new) : null,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 250),
            'url' => substr((string) request()->fullUrl(), 0, 250),
        ]);
    }

    protected static function shouldLog(Model $model, array $old, array $new): bool
    {
        if ($model instanceof AuditLog) {
            return false;
        }

        // Only tenant-scoped records are audited.
        return ! empty($model->tenant_id) || app(TenantContext::class)->check();
    }

    public static function typeOf(Model $model): string
    {
        $map = Relation::morphMap();
        $key = array_search($model::class, $map, true);

        return $key ?: $model::class;
    }
}
