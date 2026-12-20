<?php

namespace App\Livewire\Settings;

use App\Models\CustomField;
use Illuminate\Support\Str;
use Livewire\Component;

class CustomFields extends Component
{
    public bool $showForm = false;

    public ?int $fieldId = null;

    public string $entity = 'contact';

    public string $key = '';

    public string $label_ar = '';

    public string $label_en = '';

    public string $type = 'text';

    public string $options = '';

    public bool $is_required = false;

    public bool $is_active = true;

    public int $sort_order = 0;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $field = CustomField::query()->findOrFail($id);
        $this->fieldId = $field->id;
        $this->entity = $field->entity;
        $this->key = $field->key;
        $this->label_ar = $field->label_ar;
        $this->label_en = $field->label_en;
        $this->type = $field->type;
        $this->options = implode("\n", $field->optionList());
        $this->is_required = $field->is_required;
        $this->is_active = $field->is_active;
        $this->sort_order = $field->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'entity' => ['required', 'in:'.implode(',', CustomField::ENTITIES)],
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'label_ar' => ['required', 'string', 'max:120'],
            'label_en' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', CustomField::TYPES)],
            'options' => ['nullable', 'string'],
            'is_required' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        $options = collect(preg_split('/\r\n|\r|\n/', $this->options))
            ->map(fn ($option) => trim($option))
            ->filter()
            ->values()
            ->all();

        $data = [
            'entity' => $this->entity,
            'key' => Str::slug($this->key, '_') ?: $this->key,
            'label_ar' => $this->label_ar,
            'label_en' => $this->label_en,
            'type' => $this->type,
            'options' => $this->type === 'select' ? $options : null,
            'is_required' => $this->is_required,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->fieldId) {
            CustomField::query()->findOrFail($this->fieldId)->update($data);
        } else {
            CustomField::create($data + ['tenant_id' => current_tenant()->id]);
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        CustomField::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    protected function resetForm(): void
    {
        $this->reset(['fieldId', 'key', 'label_ar', 'label_en', 'options']);
        $this->entity = 'contact';
        $this->type = 'text';
        $this->is_required = false;
        $this->is_active = true;
        $this->sort_order = 0;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings.custom-fields', [
            'fields' => CustomField::query()->orderBy('entity')->orderBy('sort_order')->get(),
        ]);
    }
}
