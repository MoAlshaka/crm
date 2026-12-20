<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Services\TenantSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(protected TenantSettings $settings) {}

    /**
     * Hold the ordered quantities for the order. Safe to call twice: an order
     * that already holds stock is skipped.
     */
    public function reserveForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->refresh();

            if ($order->stock_reserved) {
                return;
            }

            $allowNegative = $this->settings->allowNegativeStock();

            foreach ($order->items()->with('product')->get() as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product || ! $product->track_stock) {
                    continue;
                }

                if (! $allowNegative && $product->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'items' => [__('crm.orders.insufficient_stock', ['product' => $product->name])],
                    ]);
                }

                $product->decrement('stock_quantity', $item->quantity);
            }

            $order->forceFill(['stock_reserved' => true])->save();
        });
    }

    /** Give the reserved quantities back to the catalogue. */
    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->refresh();

            if (! $order->stock_reserved) {
                return;
            }

            foreach ($order->items()->get() as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product || ! $product->track_stock) {
                    continue;
                }

                $product->increment('stock_quantity', $item->quantity);
            }

            $order->forceFill(['stock_reserved' => false])->save();
        });
    }

    /** Manual stock adjustment (used by the products screen and the API). */
    public function adjustStock(Product $product, int $delta): Product
    {
        return DB::transaction(function () use ($product, $delta) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $newQuantity = (int) $locked->stock_quantity + $delta;

            if ($newQuantity < 0 && ! $this->settings->allowNegativeStock()) {
                throw ValidationException::withMessages([
                    'stock_quantity' => [__('crm.products.stock_cannot_be_negative')],
                ]);
            }

            $locked->forceFill(['stock_quantity' => $newQuantity])->save();

            return $locked;
        });
    }
}
