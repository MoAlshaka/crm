<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceList extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'currency', 'discount_percent', 'is_default', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean', 'discount_percent' => 'decimal:2'];

    public function items(): HasMany
    {
        return $this->hasMany(PriceListItem::class);
    }

    public function auditLabel(): string
    {
        return $this->name;
    }
}
