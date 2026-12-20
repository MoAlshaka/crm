<?php

namespace App\Services;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CustomFieldService
{
    public function fields(string $entity, bool $onlyActive = true): Collection
    {
        return CustomField::query()
            ->where('entity', $entity)
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function values(Model $model, string $entity): array
    {
        $fields = $this->fields($entity, false);

        if ($fields->isEmpty()) {
            return [];
        }

        $stored = CustomFieldValue::query()
            ->where('entity_type', $entity)
            ->where('entity_id', $model->getKey())
            ->get()
            ->keyBy('custom_field_id');

        $values = [];
        foreach ($fields as $field) {
            $values[$field->key] = $stored[$field->id]->value ?? null;
        }

        return $values;
    }

    public function save(Model $model, string $entity, array $values): void
    {
        foreach ($this->fields($entity, false) as $field) {
            if (! array_key_exists($field->key, $values)) {
                continue;
            }

            $value = $values[$field->key];

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            if (is_array($value)) {
                $value = implode(',', $value);
            }

            CustomFieldValue::updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'entity_type' => $entity,
                    'entity_id' => $model->getKey(),
                ],
                [
                    'tenant_id' => $model->tenant_id,
                    'value' => $value === null ? null : (string) $value,
                ]
            );
        }
    }

    public function rules(string $entity): array
    {
        $rules = [];

        foreach ($this->fields($entity) as $field) {
            $rule = [$field->is_required ? 'required' : 'nullable'];

            $rule[] = match ($field->type) {
                'number' => 'numeric',
                'date' => 'date',
                'boolean' => 'boolean',
                'select' => 'string',
                default => 'string',
            };

            $rules['custom.'.$field->key] = $rule;
        }

        return $rules;
    }

    public function applyFilter(Builder $query, string $entity, int $fieldId, string $value): Builder
    {
        $ids = CustomFieldValue::query()
            ->where('custom_field_id', $fieldId)
            ->where('entity_type', $entity)
            ->where('value', 'like', '%'.$value.'%')
            ->pluck('entity_id');

        return $query->whereIn($query->getModel()->getTable().'.id', $ids);
    }

    public function display(Model $model, string $entity): array
    {
        $fields = $this->fields($entity, false);
        $values = $this->values($model, $entity);
        $result = [];

        foreach ($fields as $field) {
            $raw = $values[$field->key] ?? null;
            if ($raw === null || $raw === '') {
                continue;
            }

            $display = match ($field->type) {
                'boolean' => $raw === '1' ? __('crm.common.yes') : __('crm.common.no'),
                'date' => $raw ? \Illuminate\Support\Carbon::parse($raw)->format('Y-m-d') : $raw,
                'number' => num($raw),
                default => $raw,
            };

            $result[] = ['label' => $field->label(), 'value' => $display];
        }

        return $result;
    }
}
