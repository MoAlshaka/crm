<div>
    <x-page-header :title="__('crm.deals.board')" :subtitle="__('crm.deals.drag_hint')">
        @can('deals.create')
            <a href="{{ route('deals.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.deals.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-3">
            <select wire:model.live="pipelineId" class="input">
                @foreach ($pipelines as $pipeline)
                    <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="owner" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
        </div>
    </div>

    <div class="mb-3 flex items-center gap-2 text-sm text-slate-600">
        <span class="font-semibold">{{ __('crm.deals.total_value') }}:</span>
        <span class="badge-indigo">{{ money($totalValue) }}</span>
    </div>

    <div class="kanban" x-data>
        @foreach ($stages as $stage)
            @php($stageDeals = $dealsByStage->get($stage->id, collect()))
            <div class="kanban-col"
                 x-on:dragover.prevent
                 x-on:drop.prevent="
                    const id = $event.dataTransfer.getData('text/plain');
                    if (id) { $wire.moveDeal(parseInt(id), {{ $stage->id }}); }
                 ">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">{{ $stage->name }}</p>
                        <p class="text-[11px] text-slate-500">{{ $stageDeals->count() }} · {{ money($stageDeals->sum('value')) }}</p>
                    </div>
                    <span class="badge-{{ $stage->is_won ? 'emerald' : ($stage->is_lost ? 'rose' : 'slate') }}">{{ $stage->probability }}%</span>
                </div>

                @foreach ($stageDeals as $deal)
                    <div class="deal-card" draggable="true"
                         x-on:dragstart="$event.dataTransfer.setData('text/plain', '{{ $deal->id }}')"
                         wire:key="deal-{{ $deal->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('deals.edit', $deal) }}" class="text-sm font-semibold text-slate-800 hover:text-indigo-600">{{ $deal->title }}</a>
                            <span class="shrink-0 text-xs font-bold text-indigo-600">{{ money($deal->value) }}</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">{{ $deal->company?->name ?? '-' }}</p>
                        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                            <span>{{ $deal->owner?->name }}</span>
                            <span>{{ $deal->expected_close_date?->format('d M') }}</span>
                        </div>
                    </div>
                @endforeach

                @if ($stageDeals->isEmpty())
                    <p class="rounded-lg border border-dashed border-slate-200 p-3 text-center text-[11px] text-slate-400">
                        {{ __('crm.deals.empty') }}
                    </p>
                @endif
            </div>
        @endforeach
    </div>
</div>
