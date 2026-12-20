<div>
    <x-page-header :title="$quote ? __('crm.quotes.edit').' — '.$quote->number : __('crm.quotes.new')">
        <a href="{{ route('quotes.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @if ($quote)
            <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="btn-secondary">{{ __('crm.quotes.pdf') }}</a>
            @can('invoices.create')
                <button type="button" wire:click="convertToInvoice" wire:confirm="{{ __('crm.quotes.convert_to_invoice') }}?" class="btn-primary">{{ __('crm.quotes.convert_to_invoice') }}</button>
            @endcan
        @endif
    </x-page-header>

    <form wire:submit="save" class="space-y-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.quotes.singular') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
                <x-field :label="__('crm.common.company')">
                    <select wire:model="company_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.deals.contact')">
                    <select wire:model="contact_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->fullName() }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.entities.deal')">
                    <select wire:model="deal_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($deals as $deal)
                            <option value="{{ $deal->id }}">{{ $deal->title }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.quotes.price_list')">
                    <select wire:model="price_list_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($priceLists as $list)
                            <option value="{{ $list->id }}">{{ $list->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.quotes.issue_date')" :error="$errors->first('issue_date')">
                    <input type="date" wire:model="issue_date" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.quotes.valid_until')" :error="$errors->first('valid_until')">
                    <input type="date" wire:model="valid_until" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model="status" class="input">
                        @foreach (\App\Models\Quote::STATUSES as $statusOption)
                            <option value="{{ $statusOption }}">{{ __('crm.quote_status.'.$statusOption) }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('crm.quotes.items') }}</h2>
                <button type="button" wire:click="addItem" class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.quotes.add_item') }}</button>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-48">{{ __('crm.products.singular') }}</th>
                            <th>{{ __('crm.quotes.item_description') }}</th>
                            <th class="w-24">{{ __('crm.quotes.quantity') }}</th>
                            <th class="w-32">{{ __('crm.quotes.unit_price') }}</th>
                            <th class="w-24">{{ __('crm.common.discount') }} %</th>
                            <th class="w-24">{{ __('crm.common.tax') }} %</th>
                            <th class="w-32">{{ __('crm.quotes.line_total') }}</th>
                            <th class="w-12"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $index => $row)
                            <tr wire:key="quote-item-{{ $index }}">
                                <td>
                                    <select wire:model.live="items.{{ $index }}.product_id" class="input">
                                        <option value="">{{ __('crm.common.none') }}</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" wire:model="items.{{ $index }}.description" class="input">
                                    @error('items.'.$index.'.description') <p class="error-text">{{ $message }}</p> @enderror
                                </td>
                                <td><input type="number" step="0.01" wire:model.live="items.{{ $index }}.quantity" class="input" dir="ltr"></td>
                                <td><input type="number" step="0.01" wire:model.live="items.{{ $index }}.unit_price" class="input" dir="ltr"></td>
                                <td><input type="number" step="0.01" wire:model.live="items.{{ $index }}.discount_percent" class="input" dir="ltr"></td>
                                <td><input type="number" step="0.01" wire:model.live="items.{{ $index }}.tax_rate" class="input" dir="ltr"></td>
                                <td class="font-semibold">{{ money($lines[$index]['line_total'] ?? 0) }}</td>
                                <td>
                                    <button type="button" wire:click="removeItem({{ $index }})" class="btn-ghost btn-sm text-rose-600">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-2">
                    <x-field :label="__('crm.quotes.discount_type')">
                        <select wire:model.live="discount_type" class="input">
                            <option value="none">{{ __('crm.common.none') }}</option>
                            <option value="percent">%</option>
                            <option value="fixed">{{ __('crm.common.value') }}</option>
                        </select>
                    </x-field>
                    @if ($discount_type !== 'none')
                        <x-field :label="__('crm.quotes.discount_value')">
                            <input type="number" step="0.01" wire:model.live="discount_value" class="input" dir="ltr">
                        </x-field>
                    @endif
                    <div class="md:col-span-2">
                        <x-field :label="__('crm.common.notes')">
                            <textarea wire:model="notes" rows="2" class="input"></textarea>
                        </x-field>
                    </div>
                    <div class="md:col-span-2">
                        <x-field :label="__('crm.quotes.terms')">
                            <textarea wire:model="terms" rows="3" class="input"></textarea>
                        </x-field>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.subtotal') }}</span><span>{{ money($previewSubtotal) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.discount') }}</span><span class="text-rose-600">-{{ money($previewDiscount) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('crm.common.tax') }}</span><span>{{ money($previewTax) }}</span></div>
                    <div class="divider my-2"></div>
                    <div class="flex justify-between text-base font-bold"><span>{{ __('crm.common.total') }}</span><span class="text-indigo-700">{{ money($previewTotal) }}</span></div>
                    <button type="submit" class="btn-primary mt-3 w-full">{{ __('crm.common.save') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>
