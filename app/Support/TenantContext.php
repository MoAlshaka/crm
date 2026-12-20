<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;

        if ($tenant) {
            if ($tenant->timezone) {
                config(['app.timezone' => $tenant->timezone]);
                date_default_timezone_set($tenant->timezone);
            }
        }
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        if ($this->tenant) {
            return $this->tenant->id;
        }

        // Fallback for the window before the tenant middleware runs
        // (for example route model binding during SubstituteBindings).
        try {
            $user = auth()->user();
        } catch (\Throwable $e) {
            return null;
        }

        return $user?->tenant_id;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }

    public function currency(): string
    {
        return $this->tenant?->currency ?? 'EGP';
    }
}
