<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomField extends Model
{
    use Auditable, BelongsToTenant;

    public const ENTITIES = ['contact', 'company', 'deal', 'lead'];

    public const TYPES = ['text', 'textarea', 'number', 'date', 'select', 'boolean'];

    protected $fillable = [
        'tenant_id', 'entity', 'key', 'label_ar', 'label_en', 'type', 'options',
        'is_required', 'sort_order', 'is_active',
    ];

    protected $casts = ['options' => 'array', 'is_required' => 'boolean', 'is_active' => 'boolean'];

    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    public function label(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : ($this->label_en ?: $this->label_ar);
    }

    public function optionList(): array
    {
        $options = $this->options ?? [];

        return array_values(array_filter(array_map('trim', $options)));
    }

    public function auditLabel(): string
    {
        return $this->label_ar;
    }
}
