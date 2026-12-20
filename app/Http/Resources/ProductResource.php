<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'unit' => $this->unit,
            'price' => $this->price,
            'cost' => $this->cost,
            'tax_rate' => $this->tax_rate,
            'track_stock' => (bool) $this->track_stock,
            'stock_quantity' => (int) $this->stock_quantity,
            'reorder_level' => (int) $this->reorder_level,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
