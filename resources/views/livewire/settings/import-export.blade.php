<div>
    <x-page-header :title="__('crm.settings.import_export')" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.settings.export_data') }}</h2></div>
            <div class="card-body space-y-3">
                @foreach (\App\Http\Controllers\ExportController::ENTITIES as $entity)
                    <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                        <span class="text-sm font-medium text-slate-700">{{ __('crm.entities.'.rtrim($entity, 's')) }}</span>
                        <div class="flex gap-2">
                            @can('export.execute')
                                <a href="{{ route('settings.export', ['entity' => $entity]) }}" class="btn-secondary btn-sm">{{ __('crm.common.export') }}</a>
                                <a href="{{ route('settings.export', ['entity' => $entity, 'template' => 1]) }}" class="btn-ghost btn-sm">{{ __('crm.settings.download_template') }}</a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.settings.import_data') }}</h2></div>
            <div class="card-body space-y-3">
                <x-field :label="__('crm.settings.entity')">
                    <select wire:model="entity" class="input">
                        <option value="contacts">{{ __('crm.entities.contact') }}</option>
                        <option value="companies">{{ __('crm.entities.company') }}</option>
                        <option value="leads">{{ __('crm.entities.lead') }}</option>
                        <option value="products">{{ __('crm.entities.product') }}</option>
                    </select>
                </x-field>
                <x-field :label="__('crm.common.choose_file')" :hint="__('crm.settings.import_hint')" :error="$errors->first('file')">
                    <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="input">
                </x-field>
                <div wire:loading wire:target="file" class="text-xs text-slate-500">{{ __('crm.common.loading') }}</div>
                <button type="button" wire:click="import" class="btn-primary">{{ __('crm.common.import') }}</button>

                @if ($result)
                    <div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                        {{ __('crm.settings.import_result', ['created' => $result['created'], 'skipped' => $result['skipped']]) }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
