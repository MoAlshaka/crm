@php($customFields = app(\App\Services\CustomFieldService::class)->fields($entity))
@if ($customFields->isNotEmpty())
    <div class="md:col-span-full">
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('crm.settings.custom_fields') }}</p>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach ($customFields as $field)
                <x-field :label="$field->label()" :error="$errors->first('custom.'.$field->key)">
                    @if ($field->type === 'select')
                        <select wire:model="custom.{{ $field->key }}" class="input">
                            <option value="">{{ __('crm.common.select') }}</option>
                            @foreach ($field->optionList() as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif ($field->type === 'boolean')
                        <select wire:model="custom.{{ $field->key }}" class="input">
                            <option value="">{{ __('crm.common.select') }}</option>
                            <option value="1">{{ __('crm.common.yes') }}</option>
                            <option value="0">{{ __('crm.common.no') }}</option>
                        </select>
                    @elseif ($field->type === 'textarea')
                        <textarea wire:model="custom.{{ $field->key }}" rows="2" class="input"></textarea>
                    @elseif ($field->type === 'date')
                        <input type="date" wire:model="custom.{{ $field->key }}" class="input" dir="ltr">
                    @elseif ($field->type === 'number')
                        <input type="number" step="any" wire:model="custom.{{ $field->key }}" class="input" dir="ltr">
                    @else
                        <input type="text" wire:model="custom.{{ $field->key }}" class="input">
                    @endif
                </x-field>
            @endforeach
        </div>
    </div>
@endif
