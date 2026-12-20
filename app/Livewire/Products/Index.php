<?php

namespace App\Livewire\Products;

use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Services\Orders\InventoryService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $tab = 'products';

    public string $search = '';

    public bool $showProductForm = false;

    public ?int $productId = null;

    public ?string $sku = null;

    public ?string $barcode = null;

    public string $name = '';

    public ?string $category = null;

    public string $unit = 'قطعة';

    public ?string $price = '0';

    public ?string $cost = '0';

    public ?string $tax_rate = '14';

    public bool $is_active = true;

    public bool $track_stock = true;

    public ?string $stock_quantity = '0';

    public ?string $reorder_level = '0';

    public ?string $description = null;

    public bool $showListForm = false;

    public ?int $listId = null;

    public string $listName = '';

    public string $listCurrency = 'EGP';

    public ?string $listDiscount = '0';

    public bool $listDefault = false;

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if ($field === 'search') {
            $this->resetPage();
        }
    }

    public function createProduct(): void
    {
        $this->resetProductForm();
        $this->showProductForm = true;
    }

    public function editProduct(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $this->productId = $product->id;
        $this->sku = $product->sku;
        $this->name = $product->name;
        $this->category = $product->category;
        $this->unit = $product->unit;
        $this->price = (string) $product->price;
        $this->cost = (string) $product->cost;
        $this->tax_rate = (string) $product->tax_rate;
        $this->is_active = $product->is_active;
        $this->barcode = $product->barcode;
        $this->track_stock = (bool) $product->track_stock;
        $this->stock_quantity = (string) $product->stock_quantity;
        $this->reorder_level = (string) $product->reorder_level;
        $this->description = $product->description;
        $this->showProductForm = true;
    }

    public function saveProduct(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['nullable', 'string', 'max:60'],
            'barcode' => ['nullable', 'string', 'max:80'],
            'stock_quantity' => ['nullable', 'integer'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $data = [
            'sku' => $this->sku ?: null,
            'barcode' => $this->barcode ?: null,
            'track_stock' => $this->track_stock,
            'reorder_level' => (int) ($this->reorder_level ?: 0),
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'price' => $this->price,
            'cost' => $this->cost ?: 0,
            'tax_rate' => $this->tax_rate,
            'is_active' => $this->is_active,
            'description' => $this->description,
        ];

        if ($this->productId) {
            $product = Product::query()->findOrFail($this->productId);
            $target = (int) ($this->stock_quantity ?: 0);

            // Stock edits go through InventoryService so the
            // allow_negative_stock setting is honoured.
            if ($this->track_stock && $target !== (int) $product->stock_quantity) {
                app(InventoryService::class)->adjustStock($product, $target - (int) $product->stock_quantity);
            }

            $product->update($data);
        } else {
            Product::create($data + [
                'tenant_id' => current_tenant()->id,
                'stock_quantity' => $this->track_stock ? (int) ($this->stock_quantity ?: 0) : 0,
            ]);
        }

        $this->showProductForm = false;
        $this->resetProductForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function deleteProduct(int $id): void
    {
        Product::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function createList(): void
    {
        $this->resetListForm();
        $this->showListForm = true;
    }

    public function editList(int $id): void
    {
        $list = PriceList::query()->findOrFail($id);
        $this->listId = $list->id;
        $this->listName = $list->name;
        $this->listCurrency = $list->currency;
        $this->listDiscount = (string) $list->discount_percent;
        $this->listDefault = $list->is_default;
        $this->showListForm = true;
    }

    public function saveList(): void
    {
        $this->validate([
            'listName' => ['required', 'string', 'max:120'],
            'listCurrency' => ['required', 'string', 'max:8'],
            'listDiscount' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $data = [
            'name' => $this->listName,
            'currency' => $this->listCurrency,
            'discount_percent' => $this->listDiscount ?: 0,
            'is_default' => $this->listDefault,
            'is_active' => true,
        ];

        if ($this->listDefault) {
            PriceList::query()->update(['is_default' => false]);
        }

        if ($this->listId) {
            PriceList::query()->findOrFail($this->listId)->update($data);
        } else {
            PriceList::create($data + ['tenant_id' => current_tenant()->id]);
        }

        $this->showListForm = false;
        $this->resetListForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function deleteList(int $id): void
    {
        PriceList::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function setListPrice(int $listId, int $productId, $price): void
    {
        PriceListItem::updateOrCreate(
            ['price_list_id' => $listId, 'product_id' => $productId],
            ['price' => $price ?: 0]
        );
    }

    protected function resetProductForm(): void
    {
        $this->reset(['productId', 'sku', 'barcode', 'name', 'category', 'price', 'cost', 'description', 'stock_quantity', 'reorder_level']);
        $this->track_stock = true;
        $this->stock_quantity = '0';
        $this->reorder_level = '0';
        $this->unit = 'قطعة';
        $this->tax_rate = (string) (current_tenant()?->default_tax_rate ?? 14);
        $this->is_active = true;
        $this->resetValidation();
    }

    protected function resetListForm(): void
    {
        $this->reset(['listId', 'listName', 'listDiscount']);
        $this->listCurrency = current_tenant()?->currency ?? 'EGP';
        $this->listDefault = false;
        $this->resetValidation();
    }

    public function render()
    {
        $products = Product::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('sku', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.products.index', [
            'products' => $products,
            'priceLists' => PriceList::query()->withCount('items')->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }
}
