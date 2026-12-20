<div>
    <x-page-header :title="$lead ? __('crm.leads.edit') : __('crm.leads.new')">
        <a href="{{ route('leads.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
    </x-page-header>

    @if (! empty($duplicates))
        <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4">
            <p class="text-sm font-semibold text-amber-800">{{ __('crm.duplicates.warning') }}</p>
            <ul class="mt-2 space-y-1 text-sm text-amber-700">
                @foreach ($duplicates as $duplicate)
                    <li>
                        <a href="{{ $duplicate['url'] }}" class="underline">{{ $duplicate['label'] }}</a>
                        — {{ $duplicate['reason'] }}
                    </li>
                @endforeach
            </ul>
            <label class="mt-3 flex items-center gap-2 text-sm font-medium text-amber-900">
                <input type="checkbox" wire:model="duplicateAck" class="rounded border-amber-400">
                {{ __('crm.duplicates.confirm') }}
            </label>
        </div>
    @endif

    <form wire:submit="save" class="space-y-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.leads.singular') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model="name" class="input">
                </x-field>
                <x-field :label="__('crm.leads.company_name')" :error="$errors->first('company_name')">
                    <input type="text" wire:model="company_name" class="input">
                </x-field>
                <x-field :label="__('crm.common.job_title')">
                    <input type="text" wire:model="job_title" class="input">
                </x-field>
                <x-field :label="__('crm.common.email')" :error="$errors->first('email')">
                    <input type="email" wire:model="email" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.phone')">
                    <input type="text" wire:model="phone" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.source')">
                    <input type="text" wire:model="source" class="input" placeholder="معرض، موقع، توصية...">
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model="status" class="input">
                        @foreach (\App\Models\Lead::STATUSES as $status)
                            <option value="{{ $status }}">{{ __('crm.lead_status.'.$status) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.leads.score')" :error="$errors->first('score')">
                    <input type="number" wire:model="score" min="0" max="100" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.value')" :error="$errors->first('value')">
                    <input type="number" step="0.01" wire:model="value" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.leads.pipeline')">
                    <select wire:model.live="pipeline_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($pipelines as $pipeline)
                            <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.leads.stage')">
                    <select wire:model="stage_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($stages as $stage)
                            <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.owner')">
                    <select wire:model="owner_id" class="input">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.team')">
                    <select wire:model="team_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.leads.expected_close')">
                    <input type="date" wire:model="expected_close_date" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.leads.lost_reason')">
                    <input type="text" wire:model="lost_reason" class="input">
                </x-field>
                <div class="md:col-span-3">
                    <x-field :label="__('crm.common.notes')">
                        <textarea wire:model="notes" rows="3" class="input"></textarea>
                    </x-field>
                </div>
                @include('partials.custom-fields', ['entity' => 'lead'])
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary">{{ __('crm.common.save') }}</button>
            <a href="{{ route('leads.index') }}" class="btn-secondary">{{ __('crm.common.cancel') }}</a>
        </div>
    </form>
</div>
