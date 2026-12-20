<?php

use App\Models\Tenant;
use App\Support\TenantContext;

if (! function_exists('current_tenant')) {
    function current_tenant(): ?Tenant
    {
        return app(TenantContext::class)->tenant();
    }
}

if (! function_exists('num')) {
    function num($value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, '.', ',');
    }
}

if (! function_exists('money')) {
    function money($value, ?string $currency = null): string
    {
        $currency = $currency ?: (current_tenant()?->currency ?? 'EGP');

        $symbols = [
            'EGP' => 'ج.م',
            'USD' => '$',
            'EUR' => '€',
            'SAR' => 'ر.س',
            'AED' => 'د.إ',
            'KWD' => 'د.ك',
        ];

        $symbol = $symbols[$currency] ?? $currency;
        $amount = number_format((float) $value, 2, '.', ',');

        return app()->getLocale() === 'ar' ? $amount.' '.$symbol : $symbol.' '.$amount;
    }
}

if (! function_exists('audit_label')) {
    function audit_label(?string $type): string
    {
        $map = [
            'company' => 'crm.entities.company',
            'contact' => 'crm.entities.contact',
            'lead' => 'crm.entities.lead',
            'deal' => 'crm.entities.deal',
            'activity' => 'crm.entities.activity',
            'quote' => 'crm.entities.quote',
            'invoice' => 'crm.entities.invoice',
            'product' => 'crm.entities.product',
            'team' => 'crm.entities.team',
            'user' => 'crm.entities.user',
            'pipeline' => 'crm.entities.pipeline',
            'stage' => 'crm.entities.stage',
            'custom_field' => 'crm.entities.custom_field',
            'role' => 'crm.entities.role',
            'price_list' => 'crm.entities.price_list',
            'tenant' => 'crm.entities.tenant',
        ];

        return isset($map[$type]) ? __($map[$type]) : (string) $type;
    }
}
