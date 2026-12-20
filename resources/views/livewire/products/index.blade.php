<div>
    <x-page-header :title="__('crm.products.title')">
        @can('products.create')
            <button type="button" wire:click="{{ $tab === 'products' ? 'createProduct' : 'createList' }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                {{ $tab === 'products' ? __('crm.products.new') : __('crm.products.new_price_list') }}
            </button>
        @endcan
    </x-page-header>

    <div class="mb-4 flex gap-2">
        <button type="button" wire:click="$set('tab', 'products')" class="{{ $tab === 'products' ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ __('crm.products.title') }}</button>
        <button type="button" wire:click="$set('tab', 'lists')" class="{{ $tab === 'lists' ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ __('crm.products.price_lists') }}</button>
    </div>

    @if ($tab === 'products')
        @if ($showProductForm)
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title">{{ $productId ? __('crm.products.edit') : __('crm.products.new') }}</h2></div>
                <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
                    <x-field :label="__('crm.products.sku')"><input type="text" wire:model="sku" class="input" dir="ltr"></x-field>
                    <div class="md:col-span-2">
                        <x-field :label="__('crm.common.name')" required :error="$errors->first('name')"><input type="text" wire:model="name" class="input"></x-field>
                    </div>
                    <x-field :label="__('crm.products.category')"><input type="text" wire:model="category" class="input"></x-field>
                    <x-field :label="__('crm.products.barcode')"><input type="text" wire:model="barcode" class="input" dir="ltr"></x-field>
                    <x-field :label="__('crm.products.unit')"><input type="text" wire:model="unit" class="input"></x-field>
                    <x-field :label="__('crm.products.price')" :error="$errors->first('price')"><input type="number" step="0.01" wire:model="price" class="input" dir="ltr"></x-field>
                    <x-field :label="__('crm.products.cost')"><input type="number" step="0.01" wire:model="cost" class="input" dir="ltr"></x-field>
                    <x-field :label="__('crm.products.tax_rate')"><input type="number" step="0.01" wire:model="tax_rate" class="input" dir="ltr"></x-field>
                    <x-field :label="__('crm.products.stock_quantity')"><input type="number" wire:model="stock_quantity" class="input" dir="ltr" @disabled(! $track_stock)></x-field>
                    <x-field :label="__('crm.products.reorder_level')"><input type="number" wire:model="reorder_level" class="input" dir="ltr" @disabled(! $track_stock)></x-field>
                    <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                        <input type="checkbox" wire:model.live="track_stock" class="rounded border-slate-300">{{ __('crm.products.track_stock') }}
                    </label>
                    <div class="md:col-span-3">
                        <x-field :label="__('crm.common.description')"><textarea wire:model="description" rows="2" class="input"></textarea></x-field>
                    </div>
                    <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">{{ __('crm.common.active') }}
                    </label>
                    <div class="flex gap-2 md:col-span-4">
                        <button type="button" wire:click="saveProduct" class="btn-primary">{{ __('crm.common.save') }}</button>
                        <button type="button" wire:click="$set('showProductForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                    </div>
                </div>
            </div>
        @endif

        <div class="card overflow-hidden">
            <div class="card-body filter-bar border-b border-slate-100">
                <input type="text" wire:model.live.debounce.300ms="search" class="input md:w-1/3" placeholder="{{ __('crm.common.search') }}">
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('crm.products.sku') }}</th>
                            <th>{{ __('crm.common.name') }}</th>
                            <th>{{ __('crm.products.category') }}</th>
                            <th>{{ __('crm.products.price') }}</th>
                            <th>{{ __('crm.products.stock_quantity') }}</th>
                            <th>{{ __('crm.products.tax_rate') }}</th>
                            <th>{{ __('crm.common.status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr wire:key="product-{{ $product->id }}">
                                <td dir="ltr" class="text-xs">{{ $product->sku ?? '-' }}</td>
                                <td class="font-medium">{{ $product->name }}</td>
                                <td>{{ $product->category ?? '-' }}</td>
                                <td>{{ money($product->price) }}</td>
                                <td>
                                    @if ($product->track_stock)
                                        <span @class(['font-medium', 'text-rose-600' => $product->isLowStock()])>{{ num($product->stock_quantity, 0) }}</span>
                                        @if ($product->isLowStock())
                                            <span class="badge-rose ms-1">{{ __('crm.products.low_stock') }}</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('crm.products.not_tracked') }}</span>
                                    @endif
                                </td>
                                <td>{{ num($product->tax_rate, 2) }}%</td>
                                <td><span class="badge-{{ $product->is_active ? 'emerald' : 'slate' }}">{{ $product->is_active ? __('crm.common.active') : __('crm.common.inactive') }}</span></td>
                                <td class="text-end">
                                    <div class="flex justify-end gap-1">
                                        @can('products.edit')
                                            <button type="button" wire:click="editProduct({{ $product->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                        @endcan
                                        @can('products.delete')
                                            <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8"><x-empty :message="__('crm.products.empty')" icon="box" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $products->links() }}</div>
        </div>
    @else
        @if ($showListForm)
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title">{{ $listId ? __('crm.common.edit') : __('crm.products.new_price_list') }}</h2></div>
                <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
                    <x-field :label="__('crm.common.name')" required :error="$errors->first('listName')"><input type="text" wire:model="listName" class="input"></x-field>
                    <x-field :label="__('crm.common.currency')"><input type="text" wire:model="listCurrency" class="input" dir="ltr"></x-field>
                    <x-field :label="__('crm.common.discount')"><input type="number" step="0.01" wire:model="listDiscount" class="input" dir="ltr"></x-field>
                    <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                        <input type="checkbox" wire:model="listDefault" class="rounded border-slate-300">{{ __('crm.products.default_list') }}
                    </label>
                    <div class="flex gap-2 md:col-span-4">
                        <button type="button" wire:click="saveList" class="btn-primary">{{ __('crm.common.save') }}</button>
                        <button type="button" wire:click="$set('showListForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($priceLists as $list)
                <div class="card" wire:key="list-{{ $list->id }}">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">{{ $list->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $list->items_count }} {{ __('crm.products.items_count') }} · {{ $list->currency }}</p>
                        </div>
                        <div class="flex gap-1">
                            @can('products.edit')
                                <button type="button" wire:click="editList({{ $list->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                            @endcan
                            @can('products.delete')
                                <button type="button" wire:click="deleteList({{ $list->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                            @endcan
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($list->is_default)
                            <span class="badge-emerald mb-2">{{ __('crm.products.default_list') }}</span>
                        @endif
                        <p class="text-sm text-slate-600">{{ __('crm.common.discount') }}: {{ num($list->discount_percent, 2) }}%</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
