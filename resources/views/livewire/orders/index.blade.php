<div>
    <x-page-header :title="__('crm.orders.title')" :subtitle="__('crm.orders.subtitle')">
        @can('orders.create')
            <a href="{{ route('orders.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> {{ __('crm.orders.new') }}
            </a>
        @endcan
    </x-page-header>

    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.orders.stats_open') }}</p>
            <p class="stat-value">{{ num($totals['open'], 0) }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.orders.stats_delivered') }}</p>
            <p class="stat-value">{{ num($totals['delivered'], 0) }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('crm.orders.stats_value') }}</p>
            <p class="stat-value">{{ money($totals['value']) }}</p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="search" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="status" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                @foreach ($statuses as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="source" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.orders.source') }}</option>
                <option value="manual">{{ __('crm.orders.sources.manual') }}</option>
                <option value="whatsapp">{{ __('crm.orders.sources.whatsapp') }}</option>
                <option value="api">{{ __('crm.orders.sources.api') }}</option>
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.orders.number') }}</th>
                        <th>{{ __('crm.orders.contact') }}</th>
                        <th>{{ __('crm.orders.items') }}</th>
                        <th>{{ __('crm.orders.total') }}</th>
                        <th>{{ __('crm.orders.source') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th>{{ __('crm.common.date') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td dir="ltr" class="font-medium">
                                <a href="{{ route('orders.show', $order) }}" class="text-indigo-600 hover:underline">{{ $order->number }}</a>
                            </td>
                            <td>
                                {{ $order->contact?->fullName() ?? '-' }}
                                <p class="text-[11px] text-slate-500" dir="ltr">{{ $order->contact?->whatsapp ?? $order->contact?->phone }}</p>
                            </td>
                            <td>{{ $order->items_count }}</td>
                            <td class="font-semibold">{{ money($order->grand_total, $order->currency) }}</td>
                            <td><span class="badge-slate">{{ __('crm.orders.sources.'.$order->source) }}</span></td>
                            <td><span class="badge-{{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                            <td class="text-xs text-slate-500">{{ $order->created_at?->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <a href="{{ route('orders.show', $order) }}" class="btn-ghost btn-sm">{{ __('crm.common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty :message="__('crm.orders.empty')" icon="box" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $orders->links() }}</div>
    </div>
</div>
