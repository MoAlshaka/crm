<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = ['name', 'guard_name', 'tenant_id', 'label_ar', 'is_system'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function scopeForTenant($query, ?int $tenantId)
    {
        return $query->where(function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
        });
    }

    public function label(): string
    {
        return $this->label_ar ?: $this->name;
    }
}
