<div>
    <x-page-header :title="__('crm.admin.stats')" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat-card"><p class="stat-label">{{ __('crm.admin.total_companies') }}</p><p class="stat-value">{{ $totalTenants }}</p></div>
        <div class="stat-card"><p class="stat-label">{{ __('crm.admin.active_companies') }}</p><p class="stat-value text-emerald-600">{{ $activeTenants }}</p></div>
        <div class="stat-card"><p class="stat-label">{{ __('crm.admin.trial') }}</p><p class="stat-value text-amber-600">{{ $trialTenants }}</p></div>
        <div class="stat-card"><p class="stat-label">{{ __('crm.admin.suspended') }}</p><p class="stat-value text-rose-600">{{ $suspendedTenants }}</p></div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">{{ __('crm.admin.companies') }}</h2>
                <a href="{{ route('admin.companies') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('crm.common.view') }}</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($recentTenants as $tenant)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <div>
                            <p class="font-medium text-slate-800">{{ $tenant->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $tenant->plan?->name ?? '-' }} · {{ $tenant->created_at?->format('Y-m-d') }}</p>
                        </div>
                        <span class="badge-{{ ['active' => 'emerald', 'trial' => 'amber', 'suspended' => 'rose'][$tenant->status] ?? 'slate' }}">
                            {{ __('crm.admin.'.$tenant->status) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.admin.plans') }}</h2></div>
            <div class="card-body space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.admin.total_users') }}</span><span class="font-semibold">{{ $totalUsers }}</span></div>
                @foreach ($planStats as $row)
                    <div class="flex justify-between"><span class="text-slate-500">{{ $row->plan?->name ?? __('crm.common.none') }}</span><span class="font-semibold">{{ $row->total }}</span></div>
                @endforeach
            </div>
        </div>
    </div>
</div>
