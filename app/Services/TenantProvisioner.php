<?php

namespace App\Services;

use App\Models\Pipeline;
use App\Models\PriceList;
use App\Models\Stage;
use App\Models\Tenant;

class TenantProvisioner
{
    public function __construct(protected RoleProvisioner $roles) {}

    public function provision(Tenant $tenant): void
    {
        app(\App\Support\TenantContext::class)->set($tenant);

        $this->roles->provision($tenant);
        $this->provisionPipelines($tenant);
        $this->provisionPriceList($tenant);

        app(\App\Support\TenantContext::class)->forget();
    }

    public function provisionPipelines(Tenant $tenant): void
    {
        $existing = Pipeline::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->exists();

        if ($existing) {
            return;
        }

        $leadPipeline = Pipeline::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'مسار تأهيل العملاء المحتملين',
            'type' => 'lead',
            'is_default' => true,
            'sort_order' => 1,
        ]);

        $this->stages($tenant, $leadPipeline, [
            ['جديد', 10, 'sky'],
            ['تم التواصل', 30, 'amber'],
            ['مؤهل', 60, 'indigo'],
            ['غير مؤهل', 0, 'rose', true, false],
            ['تم التحويل', 100, 'emerald', false, true],
        ]);

        $salesPipeline = Pipeline::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'مسار المبيعات',
            'type' => 'deal',
            'is_default' => true,
            'sort_order' => 2,
        ]);

        $this->stages($tenant, $salesPipeline, [
            ['تأهيل الفرصة', 10, 'slate'],
            ['عرض سعر', 30, 'sky'],
            ['تفاوض', 60, 'amber'],
            ['بانتظار الموافقة', 80, 'indigo'],
            ['مغلقة ناجحة', 100, 'emerald', false, true],
            ['مغلقة خاسرة', 0, 'rose', true, false],
        ]);

        $renewalPipeline = Pipeline::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'مسار التجديد',
            'type' => 'deal',
            'is_default' => false,
            'sort_order' => 3,
        ]);

        $this->stages($tenant, $renewalPipeline, [
            ['مستحق للتجديد', 25, 'sky'],
            ['تم التواصل', 50, 'amber'],
            ['تم التجديد', 100, 'emerald', false, true],
            ['لم يتم التجديد', 0, 'rose', true, false],
        ]);
    }

    protected function stages(Tenant $tenant, Pipeline $pipeline, array $stages): void
    {
        foreach ($stages as $index => $stage) {
            Stage::withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenant->id,
                'pipeline_id' => $pipeline->id,
                'name' => $stage[0],
                'probability' => $stage[1],
                'color' => $stage[2],
                'is_lost' => $stage[3] ?? false,
                'is_won' => $stage[4] ?? false,
                'sort_order' => $index + 1,
            ]);
        }
    }

    protected function provisionPriceList(Tenant $tenant): void
    {
        $exists = PriceList::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->exists();

        if ($exists) {
            return;
        }

        PriceList::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'قائمة الأسعار الافتراضية',
            'currency' => $tenant->currency,
            'discount_percent' => 0,
            'is_default' => true,
            'is_active' => true,
        ]);
    }
}
