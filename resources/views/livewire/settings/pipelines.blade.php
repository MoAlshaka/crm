<div>
    <x-page-header :title="__('crm.settings.pipelines')">
        <button type="button" wire:click="createPipeline" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.settings.new_pipeline') }}</button>
    </x-page-header>

    @if ($showPipelineForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $pipelineId ? __('crm.common.edit') : __('crm.settings.new_pipeline') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('pipelineName')">
                    <input type="text" wire:model="pipelineName" class="input">
                </x-field>
                <x-field :label="__('crm.common.type')">
                    <select wire:model="pipelineType" class="input">
                        <option value="deal">{{ __('crm.entities.deal') }}</option>
                        <option value="lead">{{ __('crm.entities.lead') }}</option>
                    </select>
                </x-field>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" wire:model="pipelineDefault" class="rounded border-slate-300">{{ __('crm.products.default_list') }}
                </label>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="savePipeline" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showPipelineForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showStageForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $stageId ? __('crm.common.edit') : __('crm.settings.new_stage') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-5">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('stageName')">
                    <input type="text" wire:model="stageName" class="input">
                </x-field>
                <x-field :label="__('crm.settings.probability')">
                    <input type="number" wire:model="stageProbability" min="0" max="100" class="input" dir="ltr">
                </x-field>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" wire:model="stageWon" class="rounded border-slate-300">{{ __('crm.settings.won_stage') }}
                </label>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" wire:model="stageLost" class="rounded border-slate-300">{{ __('crm.settings.lost_stage') }}
                </label>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="saveStage" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showStageForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="space-y-4">
        @foreach ($pipelines as $pipeline)
            <div class="card" wire:key="pipeline-{{ $pipeline->id }}">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">{{ $pipeline->name }}
                            <span class="badge-slate ms-2">{{ __('crm.entities.'.$pipeline->type) }}</span>
                            @if ($pipeline->is_default)<span class="badge-emerald ms-1">{{ __('crm.products.default_list') }}</span>@endif
                        </h2>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" wire:click="addStage({{ $pipeline->id }})" class="btn-secondary btn-sm">{{ __('crm.settings.new_stage') }}</button>
                        <button type="button" wire:click="editPipeline({{ $pipeline->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                        <button type="button" wire:click="deletePipeline({{ $pipeline->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($pipeline->stages as $stage)
                        <div class="flex items-center justify-between px-5 py-2.5 text-sm" wire:key="stage-{{ $stage->id }}">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ ['slate' => '#94a3b8', 'sky' => '#38bdf8', 'amber' => '#fbbf24', 'indigo' => '#818cf8', 'emerald' => '#34d399', 'rose' => '#fb7185'][$stage->color] ?? '#94a3b8' }}"></span>
                                <span class="font-medium text-slate-800">{{ $stage->name }}</span>
                                <span class="badge-slate">{{ $stage->probability }}%</span>
                                @if ($stage->is_won)<span class="badge-emerald">{{ __('crm.deals.won') }}</span>@endif
                                @if ($stage->is_lost)<span class="badge-rose">{{ __('crm.deals.lost') }}</span>@endif
                                <span class="text-xs text-slate-400">{{ $stage->deals_count }} {{ __('crm.entities.deal') }}</span>
                            </div>
                            <div class="flex gap-1">
                                <button type="button" wire:click="moveStage({{ $stage->id }}, 'up')" class="btn-ghost btn-sm">↑</button>
                                <button type="button" wire:click="moveStage({{ $stage->id }}, 'down')" class="btn-ghost btn-sm">↓</button>
                                <button type="button" wire:click="editStage({{ $stage->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                <button type="button" wire:click="deleteStage({{ $stage->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
