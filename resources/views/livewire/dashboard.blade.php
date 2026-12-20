<div>
    <x-page-header :title="__('crm.dashboard.title')" :subtitle="__('crm.dashboard.welcome').', '.auth()->user()->name">
        <select wire:model.live="range" class="input w-40">
            <option value="month">{{ __('crm.dashboard.range_this_month') }}</option>
            <option value="quarter">{{ __('crm.dashboard.range_this_quarter') }}</option>
            <option value="year">{{ __('crm.dashboard.range_this_year') }}</option>
        </select>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.dashboard.pipeline_value') }}</p>
            <p class="stat-value">{{ money($pipelineValue) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $openCount }} {{ __('crm.dashboard.open_deals') }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.dashboard.weighted_value') }}</p>
            <p class="stat-value">{{ money($weightedValue) }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.dashboard.deals_won') }}</p>
            <p class="stat-value text-emerald-600">{{ money($wonValue) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $wonCount }} / {{ $lostCount }} {{ __('crm.dashboard.deals_lost') }} · {{ $winRate }}%</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.dashboard.activities_today') }}</p>
            <p class="stat-value">{{ $activitiesToday }}</p>
            <p class="mt-1 text-xs {{ $overdueActivities > 0 ? 'text-rose-600 font-semibold' : 'text-slate-500' }}">
                {{ $overdueActivities }} {{ __('crm.dashboard.overdue_activities') }}
            </p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">{{ __('crm.dashboard.deals_by_stage') }}</h2>
                @can('deals.view')
                    <a href="{{ route('deals.board') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('crm.deals.board') }}</a>
                @endcan
            </div>
            <div class="card-body space-y-3">
                @forelse ($stages as $stage)
                    @php
                        $max = max($stages->max('deals_sum_value') ?: 0, 1);
                        $width = min(100, round(((float) $stage->deals_sum_value / $max) * 100));
                    @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700">{{ $stage->name }} <span class="text-slate-400">· {{ $stage->pipeline?->name }}</span></span>
                            <span class="text-slate-500">{{ $stage->deals_count }} · {{ money($stage->deals_sum_value ?? 0) }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-indigo-500" style="width: {{ $width }}%"></div>
                        </div>
                    </div>
                @empty
                    <x-empty :message="__('crm.dashboard.no_data')" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ $isSalesRep ? __('crm.deals.title') : __('crm.dashboard.leaderboard') }}</h2></div>
            <div class="card-body">
                @if ($isSalesRep)
                    <ul class="space-y-2">
                        @forelse ($topDeals as $deal)
                            <li class="flex items-center justify-between text-sm">
                                <span class="truncate text-slate-700">{{ $deal->title }}</span>
                                <span class="font-semibold text-slate-900">{{ money($deal->value) }}</span>
                            </li>
                        @empty
                            <x-empty :message="__('crm.dashboard.no_data')" />
                        @endforelse
                    </ul>
                @else
                    <ol class="space-y-3">
                        @forelse ($leaderboard as $index => $row)
                            <li class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ $index + 1 }}</span>
                                    <span class="text-sm text-slate-700">{{ $row->owner?->name ?? '-' }}</span>
                                </div>
                                <div class="text-end">
                                    <p class="text-sm font-semibold text-slate-900">{{ money($row->won_value) }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $row->deals_count }} {{ __('crm.dashboard.deals_count') }}</p>
                                </div>
                            </li>
                        @empty
                            <x-empty :message="__('crm.dashboard.no_data')" />
                        @endforelse
                    </ol>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.dashboard.top_deals') }}</h2></div>
            <div class="card-body space-y-2">
                @forelse ($topDeals as $deal)
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-800">{{ $deal->title }}</p>
                            <p class="text-[11px] text-slate-500">{{ $deal->company?->name ?? '-' }} · {{ $deal->stage?->name }}</p>
                        </div>
                        <span class="shrink-0 font-semibold text-slate-900">{{ money($deal->value) }}</span>
                    </div>
                @empty
                    <x-empty :message="__('crm.dashboard.no_data')" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.dashboard.recent_activity') }}</h2></div>
            <div class="card-body space-y-3">
                @forelse ($recentActivities as $activity)
                    <div class="flex items-start gap-2 text-sm">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-800">{{ $activity->subject }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ $activity->typeLabel() }} · {{ $activity->owner?->name }} ·
                                {{ $activity->created_at?->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                @empty
                    <x-empty :message="__('crm.dashboard.no_data')" />
                @endforelse
            </div>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div class="stat-card"><p class="stat-label">{{ __('crm.dashboard.contacts_count') }}</p><p class="stat-value">{{ $contactsCount }}</p></div>
                <div class="stat-card"><p class="stat-label">{{ __('crm.dashboard.companies_count') }}</p><p class="stat-value">{{ $companiesCount }}</p></div>
                <div class="stat-card"><p class="stat-label">{{ __('crm.dashboard.leads_new') }}</p><p class="stat-value">{{ $newLeads }}</p></div>
                <div class="stat-card"><p class="stat-label">{{ __('crm.nav.users') }}</p><p class="stat-value">{{ $usersCount }}</p></div>
            </div>

            @if ($finance)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('crm.invoices.outstanding') }}</h2></div>
                    <div class="card-body space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.dashboard.outstanding') }}</span><span class="font-semibold">{{ money($finance['outstanding']) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.dashboard.collected') }}</span><span class="font-semibold text-emerald-600">{{ money($finance['collected']) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.dashboard.invoices_due') }}</span><span class="font-semibold">{{ $finance['due_count'] }}</span></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
