<?php

namespace App\Services;

use App\Models\Tenant;
use App\Support\TenantContext;

/**
 * Reads and writes the per-tenant settings stored in tenants.settings.
 * WhatsApp / inventory behaviour is driven from here so the toggles in the
 * UI actually change what the webhook and the order flow do.
 */
class TenantSettings
{
    public function __construct(protected TenantContext $context) {}

    public function tenant(): ?Tenant
    {
        return $this->context->tenant();
    }

    public function get(string $key, $default = null)
    {
        $tenant = $this->tenant();

        if (! $tenant) {
            return $default;
        }

        $value = data_get($tenant->settings ?? [], $key, $default);

        return $value === null ? $default : $value;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        return (bool) $this->get($key, $default);
    }

    public function autoCreateContact(): bool
    {
        return $this->boolean('whatsapp.auto_create_contact', true);
    }

    public function autoCreateLead(): bool
    {
        return $this->boolean('whatsapp.auto_create_lead', false);
    }

    public function allowNegativeStock(): bool
    {
        return $this->boolean('inventory.allow_negative_stock', false);
    }

    public function countryCode(): string
    {
        $code = strtoupper((string) $this->get('whatsapp.country_code', config('whatsapp.default_country_code', 'EG')));

        return $code !== '' ? $code : 'EG';
    }

    /**
     * Merge the given keys into the tenant's settings JSON.
     *
     * @param  array<string, mixed>  $values
     */
    public function put(array $values): void
    {
        $tenant = $this->tenant();

        if (! $tenant) {
            return;
        }

        $settings = $tenant->settings ?? [];

        foreach ($values as $key => $value) {
            data_set($settings, $key, $value);
        }

        $tenant->settings = $settings;
        $tenant->save();
    }
}
