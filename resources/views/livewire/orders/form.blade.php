<div>
    <x-page-header :title="$order ? __('crm.orders.edit') : __('crm.orders.new')" :subtitle="__('crm.orders.form_subtitle')">
        <a href="{{ route('orders.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
    </x-page-header>

    @if ($conversationId)
        <div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            {{ __('crm.orders.linked_to_conversation') }}
            <a href="{{ route('inbox.index', ['conversation' => $conversationId]) }}" class="font-semibold underline">{{ __('crm.inbox.open_chat') }}</a>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <x-field :label="__('crm.orders.contact')" required :error="$errors->first('contactId')">
                    <div class="flex gap-2">
                        <input type="search" wire:model.live.debounce.400ms="contactSearch" class="input" placeholder="{{ __('crm.common.search') }}">
                        <select wire:model="contactId" class="input">
                            <option value="">{{ __('crm.orders.select_contact') }}</option>
                            @foreach ($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->fullName() }} — {{ $contact->whatsapp ?? $contact->phone }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-field>
            </div>
            <x-field :label="__('crm.common.owner')">
                <select wire:model="assignedTo" class="input">
                    <option value="">{{ __('crm.common.none') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field :label="__('crm.common.status')">
                <select wire:model="status" class="input">
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h2 class="card-title">{{ __('crm.orders.items') }}</h2>
            <button type="button" wire:click="addItem" class="btn-secondary btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> {{ __('crm.orders.add_item') }}
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th style="min-width: 220px">{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.orders.quantity') }}</th>
                        <th>{{ __('crm.orders.unit_price') }}</th>
                        <th>{{ __('crm.common.discount') }}</th>
                        <th>{{ __('crm.common.tax') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $index => $item)
                        <tr wire:key="item-{{ $index }}">
                            <td>
                                <select wire:model.live="items.{{ $index }}.product_id" class="input mb-1">
                                    <option value="">{{ __('crm.orders.free_text_line') }}</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }} ({{ num($product->stock_quantity, 0) }})</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="items.{{ $index }}.product_name" class="input" placeholder="{{ __('crm.common.name') }}">
                                @error('items.'.$index.'.product_name') <p class="error-text">{{ $message }}</p> @enderror
                            </td>
                            <td class="w-24">
                                <input type="number" min="1" wire:model="items.{{ $index }}.quantity" class="input" dir="ltr">
                                @error('items.'.$index.'.quantity') <p class="error-text">{{ $message }}</p> @enderror
                            </td>
                            <td class="w-32"><input type="number" step="0.01" min="0" wire:model="items.{{ $index }}.unit_price" class="input" dir="ltr"></td>
                            <td class="w-28"><input type="number" step="0.01" min="0" wire:model="items.{{ $index }}.discount" class="input" dir="ltr"></td>
                            <td class="w-28"><input type="number" step="0.01" min="0" wire:model="items.{{ $index }}.tax" class="input" dir="ltr"></td>
                            <td class="text-end">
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
            <div class="card-body space-y-3">
                <x-field :label="__('crm.common.notes')">
                    <textarea wire:model="notes" rows="3" class="input"></textarea>
                </x-field>
                @error('status') <p class="error-text">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="card">
            <div class="card-body space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">{{ __('crm.common.subtotal') }}</span>
                    <span class="font-medium">{{ money($totals['subtotal']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">{{ __('crm.common.discount') }}</span>
                    <input type="number" step="0.01" min="0" wire:model="discount" class="input !w-28" dir="ltr">
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">{{ __('crm.orders.shipping') }}</span>
                    <input type="number" step="0.01" min="0" wire:model="shipping" class="input !w-28" dir="ltr">
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">{{ __('crm.common.tax') }}</span>
                    <span class="font-medium">{{ money($totals['tax_total']) }}</span>
                </div>
                <div class="divider"></div>
                <div class="flex items-center justify-between text-base">
                    <span class="font-semibold">{{ __('crm.orders.total') }}</span>
                    <span class="font-bold text-indigo-600">{{ money($totals['grand_total']) }}</span>
                </div>
                <button type="button" wire:click="save" class="btn-primary w-full">{{ __('crm.common.save') }}</button>
            </div>
        </div>
    </div>
</div>
