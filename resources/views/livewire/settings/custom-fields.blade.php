<div>
    <x-page-header :title="__('crm.settings.custom_fields')" :subtitle="__('crm.settings.custom_fields')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.settings.new_custom_field') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $fieldId ? __('crm.common.edit') : __('crm.settings.new_custom_field') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.settings.entity')">
                    <select wire:model="entity" class="input">
                        @foreach (\App\Models\CustomField::ENTITIES as $entityOption)
                            <option value="{{ $entityOption }}">{{ __('crm.entities.'.$entityOption) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.key')" required :error="$errors->first('key')" :hint="'a-z, 0-9, _'">
                    <input type="text" wire:model="key" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.settings.field_type')">
                    <select wire:model.live="type" class="input">
                        @foreach (\App\Models\CustomField::TYPES as $typeOption)
                            <option value="{{ $typeOption }}">{{ __('crm.custom_field_types.'.$typeOption) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.label_ar')" required :error="$errors->first('label_ar')">
                    <input type="text" wire:model="label_ar" class="input">
                </x-field>
                <x-field :label="__('crm.settings.label_en')" required :error="$errors->first('label_en')">
                    <input type="text" wire:model="label_en" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.value')" :hint="__('crm.settings.options_hint')">
                    <input type="number" wire:model="sort_order" class="input" dir="ltr">
                </x-field>
                @if ($type === 'select')
                    <div class="md:col-span-3">
                        <x-field :label="__('crm.settings.options')" :hint="__('crm.settings.options_hint')">
                            <textarea wire:model="options" rows="3" class="input"></textarea>
                        </x-field>
                    </div>
                @endif
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="is_required" class="rounded border-slate-300">{{ __('crm.common.required') }}
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">{{ __('crm.common.active') }}
                </label>
                <div class="flex gap-2 md:col-span-3">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.settings.entity') }}</th>
                        <th>{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.settings.key') }}</th>
                        <th>{{ __('crm.settings.field_type') }}</th>
                        <th>{{ __('crm.common.required') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fields as $field)
                        <tr wire:key="field-{{ $field->id }}">
                            <td><span class="badge-slate">{{ __('crm.entities.'.$field->entity) }}</span></td>
                            <td class="font-medium">{{ $field->label_ar }} <span class="text-xs text-slate-400">{{ $field->label_en }}</span></td>
                            <td dir="ltr" class="text-xs">{{ $field->key }}</td>
                            <td>{{ __('crm.custom_field_types.'.$field->type) }}</td>
                            <td>{{ $field->is_required ? __('crm.common.yes') : __('crm.common.no') }}</td>
                            <td><span class="badge-{{ $field->is_active ? 'emerald' : 'slate' }}">{{ $field->is_active ? __('crm.common.active') : __('crm.common.inactive') }}</span></td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $field->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                    <button type="button" wire:click="delete({{ $field->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty :message="__('crm.common.no_results')" icon="tag" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
