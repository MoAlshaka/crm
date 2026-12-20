<div>
    <x-page-header :title="$deal ? __('crm.deals.edit') : __('crm.deals.new')">
        <a href="{{ route('deals.board') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @if ($deal)
            @can('deals.delete')
                <button type="button" wire:click="delete" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-danger">{{ __('crm.common.delete') }}</button>
            @endcan
        @endif
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">{{ __('crm.deals.singular') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-field :label="__('crm.deals.title_field')" required :error="$errors->first('title')">
                        <input type="text" wire:model="title" class="input">
                    </x-field>
                </div>
                <x-field :label="__('crm.common.company')">
                    <select wire:model="company_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.deals.contact')">
                    <select wire:model="contact_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->fullName() }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.deals.pipeline')">
                    <select wire:model.live="pipeline_id" class="input">
                        @foreach ($pipelines as $pipeline)
                            <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.deals.stage')">
                    <select wire:model.live="stage_id" class="input">
                        @foreach ($stages as $stage)
                            <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.deals.deal_value')" :error="$errors->first('value')">
                    <input type="number" step="0.01" wire:model="value" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.deals.probability')" :hint="'%'">
                    <input type="number" wire:model="probability" min="0" max="100" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.deals.expected_close')">
                    <input type="date" wire:model="expected_close_date" class="input" dir="ltr">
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
                <x-field :label="__('crm.common.source')">
                    <input type="text" wire:model="source" class="input">
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model.live="status" class="input">
                        <option value="open">{{ __('crm.deal_status.open') }}</option>
                        <option value="won">{{ __('crm.deal_status.won') }}</option>
                        <option value="lost">{{ __('crm.deal_status.lost') }}</option>
                    </select>
                </x-field>
                @if ($status === 'lost')
                    <x-field :label="__('crm.deals.lost_reason')" required :error="$errors->first('lost_reason')">
                        <input type="text" wire:model="lost_reason" class="input">
                    </x-field>
                @endif
                <div class="md:col-span-2">
                    <x-field :label="__('crm.common.description')">
                        <textarea wire:model="description" rows="3" class="input"></textarea>
                    </x-field>
                </div>
                @include('partials.custom-fields', ['entity' => 'deal'])
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn-primary w-full">{{ __('crm.common.save') }}</button>
                    <a href="{{ route('deals.board') }}" class="btn-secondary mt-2 w-full">{{ __('crm.common.cancel') }}</a>
                </div>
            </div>

            @if ($deal)
                <livewire:activities.timeline record-type="deal" :record-id="$deal->id" :key="'timeline-deal-'.$deal->id" />
            @endif
        </div>
    </form>
</div>
