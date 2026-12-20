<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $context = app(TenantContext::class);
            $table = $builder->getModel()->getTable();

            if ($context->id()) {
                $builder->where($table.'.tenant_id', $context->id());
            } else {
                // No tenant resolved: never leak another tenant's rows.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $model->tenant_id = app(TenantContext::class)->id();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Query builder without the tenant scope (used by the platform admin area and seeders).
     */
    public static function withoutTenantScope(): Builder
    {
        return static::withoutGlobalScope('tenant');
    }

    /**
     * Resolve a record for the current tenant only, or fail.
     */
    public static function findForTenant(int $id): ?static
    {
        return static::query()->whereKey($id)->first();
    }
}
