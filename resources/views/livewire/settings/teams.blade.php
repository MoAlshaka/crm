<div>
    <x-page-header :title="__('crm.settings.teams')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.settings.new_team') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $teamId ? __('crm.common.edit') : __('crm.settings.new_team') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model="name" class="input">
                </x-field>
                <x-field :label="__('crm.settings.manager')">
                    <select wire:model="manager_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.description')">
                    <input type="text" wire:model="description" class="input">
                </x-field>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">{{ __('crm.common.active') }}
                </label>
                <div class="flex gap-2 md:col-span-3">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach ($teams as $team)
            <div class="card" wire:key="team-{{ $team->id }}">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">{{ $team->name }}</h2>
                        <p class="text-xs text-slate-500">{{ __('crm.settings.manager') }}: {{ $team->manager?->name ?? '-' }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" wire:click="edit({{ $team->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                        <button type="button" wire:click="delete({{ $team->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                    </div>
                </div>
                <div class="card-body space-y-2">
                    <p class="text-xs font-semibold text-slate-500">{{ __('crm.settings.members') }} ({{ $team->members->count() }})</p>
                    @forelse ($team->members as $member)
                        <div class="flex items-center justify-between text-sm">
                            <span>{{ $member->name }}</span>
                            <button type="button" wire:click="removeMember({{ $member->id }})" class="text-xs text-rose-600 hover:underline">{{ __('crm.common.remove') }}</button>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('crm.common.no_results') }}</p>
                    @endforelse

                    @if ($unassigned->isNotEmpty())
                        <div class="pt-2">
                            <select wire:change="addMember({{ $team->id }}, $event.target.value)" class="input">
                                <option value="">{{ __('crm.common.add') }}...</option>
                                @foreach ($unassigned as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
