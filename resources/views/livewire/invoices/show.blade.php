<div>
    <x-page-header :title="__('crm.invoices.singular').' '.$invoice->number" :subtitle="$invoice->company?->name">
        <a href="{{ route('invoices.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn-secondary">{{ __('crm.invoices.pdf') }}</a>
        @can('invoices.edit')
            <a href="{{ route('invoices.edit', $invoice) }}" class="btn-secondary">{{ __('crm.common.edit') }}</a>
            @if ($invoice->status === 'draft')
                <button type="button" wire:click="markSent" class="btn-primary">{{ __('crm.invoices.mark_sent') }}</button>
            @endif
        @endcan
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="card">
                <div class="card-body grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('crm.common.status') }}</p>
                        <p class="text-sm font-semibold">
                            <span class="badge-{{ $invoice->status === 'paid' ? 'emerald' : ($invoice->isOverdue() ? 'rose' : 'sky') }}">{{ $invoice->statusLabel() }}</span>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('crm.invoices.issue_date') }}</p>
                        <p class="text-sm font-semibold">{{ $invoice->issue_date?->format('Y-m-d') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('crm.invoices.due_date') }}</p>
                        <p class="text-sm font-semibold">{{ $invoice->due_date?->format('Y-m-d') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('crm.common.owner') }}</p>
                        <p class="text-sm font-semibold">{{ $invoice->owner?->name ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.quotes.items') }}</h2></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('crm.quotes.item_description') }}</th>
                                <th>{{ __('crm.quotes.quantity') }}</th>
                                <th>{{ __('crm.quotes.unit_price') }}</th>
                                <th>{{ __('crm.common.discount') }}</th>
                                <th>{{ __('crm.common.tax') }}</th>
                                <th>{{ __('crm.quotes.line_total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description }}</td>
                                    <td>{{ num($item->quantity, 2) }}</td>
                                    <td>{{ money($item->unit_price, $invoice->currency) }}</td>
                                    <td>{{ money($item->line_discount, $invoice->currency) }}</td>
                                    <td>{{ money($item->line_tax, $invoice->currency) }}</td>
                                    <td class="font-semibold">{{ money($item->line_total, $invoice->currency) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 p-4">
                    <div class="ms-auto max-w-xs space-y-1 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.subtotal') }}</span><span>{{ money($invoice->subtotal, $invoice->currency) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.discount') }}</span><span class="text-rose-600">-{{ money($invoice->discount_amount, $invoice->currency) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.tax') }}</span><span>{{ money($invoice->tax_amount, $invoice->currency) }}</span></div>
                        <div class="flex justify-between border-t pt-1 text-base font-bold"><span>{{ __('crm.common.total') }}</span><span>{{ money($invoice->total, $invoice->currency) }}</span></div>
                        <div class="flex justify-between text-emerald-600"><span>{{ __('crm.invoices.amount_paid') }}</span><span>{{ money($invoice->amount_paid, $invoice->currency) }}</span></div>
                        <div class="flex justify-between font-bold text-rose-600"><span>{{ __('crm.invoices.balance') }}</span><span>{{ money($invoice->balance, $invoice->currency) }}</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.invoices.payments') }}</h2></div>
                <div class="card-body space-y-3">
                    @forelse ($payments as $payment)
                        <div class="flex items-center justify-between text-sm">
                            <div>
                                <p class="font-semibold text-slate-800">{{ money($payment->amount, $invoice->currency) }}</p>
                                <p class="text-[11px] text-slate-500">{{ $payment->paid_at?->format('Y-m-d') }} · {{ __('crm.payment_methods.'.$payment->method) }}</p>
                            </div>
                            @can('payments.create')
                                <button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                            @endcan
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('crm.common.no_results') }}</p>
                    @endforelse
                </div>
            </div>

            @can('payments.create')
                @if ($invoice->balance > 0)
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">{{ __('crm.invoices.add_payment') }}</h2></div>
                        <div class="card-body space-y-3">
                            <x-field :label="__('crm.invoices.payment_amount')" :error="$errors->first('amount')">
                                <input type="number" step="0.01" wire:model="amount" class="input" dir="ltr">
                            </x-field>
                            <x-field :label="__('crm.invoices.payment_date')">
                                <input type="date" wire:model="paid_at" class="input" dir="ltr">
                            </x-field>
                            <x-field :label="__('crm.invoices.payment_method')">
                                <select wire:model="method" class="input">
                                    @foreach (['cash', 'bank_transfer', 'cheque', 'card', 'other'] as $methodOption)
                                        <option value="{{ $methodOption }}">{{ __('crm.payment_methods.'.$methodOption) }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                            <x-field :label="__('crm.invoices.reference')">
                                <input type="text" wire:model="reference" class="input" dir="ltr">
                            </x-field>
                            <button type="button" wire:click="addPayment" class="btn-primary w-full">{{ __('crm.invoices.add_payment') }}</button>
                        </div>
                    </div>
                @endif
            @endcan
        </div>
    </div>
</div>
