<div>
    <x-page-header :title="__('crm.orders.order').' '.$order->number" :subtitle="$order->contact?->fullName()">
        <a href="{{ route('orders.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @if (in_array($order->status->value, ['draft', 'pending']) && auth()->user()?->can('orders.edit'))
            <a href="{{ route('orders.edit', $order) }}" class="btn-secondary">{{ __('crm.common.edit') }}</a>
        @endif
    </x-page-header>

    @error('status') <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div> @enderror

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">{{ __('crm.orders.items') }}</h2>
                <span class="badge-{{ $order->status->color() }}">{{ $order->status->label() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('crm.common.name') }}</th>
                            <th>{{ __('crm.orders.quantity') }}</th>
                            <th>{{ __('crm.orders.unit_price') }}</th>
                            <th>{{ __('crm.common.discount') }}</th>
                            <th>{{ __('crm.common.tax') }}</th>
                            <th>{{ __('crm.common.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr wire:key="line-{{ $item->id }}">
                                <td>
                                    <p class="font-medium">{{ $item->product_name }}</p>
                                    <p class="text-[11px] text-slate-500" dir="ltr">{{ $item->sku }}</p>
                                </td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ money($item->unit_price, $order->currency) }}</td>
                                <td>{{ money($item->discount, $order->currency) }}</td>
                                <td>{{ money($item->tax, $order->currency) }}</td>
                                <td class="font-semibold">{{ money($item->total, $order->currency) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.subtotal') }}</span><span>{{ money($order->subtotal, $order->currency) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.discount') }}</span><span>{{ money($order->discount_total, $order->currency) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.orders.shipping') }}</span><span>{{ money($order->shipping_total, $order->currency) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.tax') }}</span><span>{{ money($order->tax_total, $order->currency) }}</span></div>
                <div class="divider"></div>
                <div class="flex justify-between text-base font-bold"><span>{{ __('crm.orders.total') }}</span><span class="text-indigo-600">{{ money($order->grand_total, $order->currency) }}</span></div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.orders.timeline') }}</h2></div>
                <div class="card-body space-y-3 text-sm">
                    @forelse ($order->statusHistories->sortByDesc('id') as $history)
                        <div class="flex items-start gap-2">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>
                            <div>
                                <p class="font-medium">
                                    {{ $history->old_status ? __('crm.orders.statuses.'.$history->old_status) : '—' }}
                                    ← {{ __('crm.orders.statuses.'.$history->new_status) }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $history->created_at?->format('Y-m-d H:i') }}
                                    · {{ $history->changedBy?->name ?? 'system' }}
                                </p>
                                @if ($history->reason)
                                    <p class="text-[11px] text-slate-500">{{ $history->reason }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-400">{{ __('crm.common.no_results') }}</p>
                    @endforelse
                </div>
            </div>

            @can('orders.change_status')
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('crm.orders.change_status') }}</h2></div>
                    <div class="card-body space-y-3">
                        <input type="text" wire:model="reason" class="input" placeholder="{{ __('crm.orders.reason') }}">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($allowed as $case)
                                @if ($case->value !== 'cancelled')
                                    <button type="button" wire:click="changeStatus('{{ $case->value }}')" class="btn-primary btn-sm">
                                        {{ $case->label() }}
                                    </button>
                                @endif
                            @endforeach
                            @if ($order->status->value !== 'cancelled')
                                <button type="button" wire:click="cancel" wire:confirm="{{ __('crm.orders.confirm_cancel') }}" class="btn-danger btn-sm">
                                    {{ __('crm.orders.cancel') }}
                                </button>
                            @endif
                        </div>
                        @if ($allowed === [])
                            <p class="text-xs text-slate-400">{{ __('crm.orders.no_transitions') }}</p>
                        @endif
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-body space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.orders.contact') }}</span>
                        <a href="{{ route('contacts.show', $order->contact_id) }}" class="text-indigo-600 hover:underline">{{ $order->contact?->fullName() }}</a>
                    </div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.orders.source') }}</span><span>{{ __('crm.orders.sources.'.$order->source) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.owner') }}</span><span>{{ $order->assignee?->name ?? '-' }}</span></div>
                    @if ($order->conversation_id)
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.inbox.chat') }}</span>
                            <a href="{{ route('inbox.index', ['conversation' => $order->conversation_id]) }}" class="text-indigo-600 hover:underline">{{ __('crm.inbox.open_chat') }}</a>
                        </div>
                    @endif
                    @if ($order->notes)
                        <div>
                            <p class="text-slate-500">{{ __('crm.common.notes') }}</p>
                            <p class="whitespace-pre-line">{{ $order->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
