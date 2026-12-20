<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Orders\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $query = Product::query();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($inner) => $inner->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhere('barcode', 'like', "%{$search}%"));
        }

        return ProductResource::collection($query->orderBy('name')->paginate(min((int) $request->integer('per_page', 50) ?: 50, 200)));
    }

    public function adjustStock(Request $request, Product $product, InventoryService $inventory): ProductResource
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $data = $request->validate([
            'delta' => ['required_without:quantity', 'integer'],
            'quantity' => ['required_without:delta', 'integer', 'min:0'],
        ]);

        $delta = isset($data['quantity'])
            ? (int) $data['quantity'] - (int) $product->stock_quantity
            : (int) $data['delta'];

        return new ProductResource($inventory->adjustStock($product, $delta));
    }
}
