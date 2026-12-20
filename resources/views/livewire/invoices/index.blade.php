<div>
    <x-page-header :title="__('crm.invoices.title')" :subtitle="__('crm.invoices.outstanding').': '.money($outstanding)">
        @can('invoices.create')
            <a href="{{ route('invoices.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.invoices.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="status" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                @foreach (\App\Models\Invoice::STATUSES as $status)
                    <option value="{{ $status }}">{{ __('crm.invoice_status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.invoices.number') }}</th>
                        <th>{{ __('crm.common.company') }}</th>
                        <th>{{ __('crm.invoices.issue_date') }}</th>
                        <th>{{ __('crm.invoices.due_date') }}</th>
                        <th>{{ __('crm.common.total') }}</th>
                        <th>{{ __('crm.invoices.balance') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr wire:key="invoice-{{ $invoice->id }}">
                            <td><a href="{{ route('invoices.show', $invoice) }}" class="font-medium text-indigo-600 hover:underline">{{ $invoice->number }}</a></td>
                            <td>{{ $invoice->company?->name ?? $invoice->contact?->fullName() ?? '-' }}</td>
                            <td>{{ $invoice->issue_date?->format('Y-m-d') }}</td>
                            <td>{{ $invoice->due_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="font-semibold">{{ money($invoice->total, $invoice->currency) }}</td>
                            <td class="{{ $invoice->balance > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600' }}">{{ money($invoice->balance, $invoice->currency) }}</td>
                            <td>
                                <span class="badge-{{ ['draft' => 'slate', 'sent' => 'sky', 'partial' => 'amber', 'paid' => 'emerald', 'overdue' => 'rose', 'cancelled' => 'slate'][$invoice->isOverdue() ? 'overdue' : $invoice->status] ?? 'slate' }}">
                                    {{ $invoice->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="flex flex-wrap justify-end gap-1">
                                    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn-ghost btn-sm">{{ __('crm.invoices.pdf') }}</a>
                                    @can('invoices.edit')
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</a>
                                    @endcan
                                    @can('invoices.delete')
                                        <button type="button" wire:click="delete({{ $invoice->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty :message="__('crm.invoices.empty')" icon="invoice" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
