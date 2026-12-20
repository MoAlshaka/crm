<div>
    <x-page-header :title="__('crm.settings.users')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.settings.new_user') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $userId ? __('crm.settings.edit_user') : __('crm.settings.new_user') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model="name" class="input">
                </x-field>
                <x-field :label="__('crm.common.email')" required :error="$errors->first('email')">
                    <input type="email" wire:model="email" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.phone')">
                    <input type="text" wire:model="phone" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.job_title')">
                    <input type="text" wire:model="job_title" class="input">
                </x-field>
                <x-field :label="__('crm.settings.role')" required :error="$errors->first('role_id')">
                    <select wire:model="role_id" class="input">
                        <option value="">{{ __('crm.common.select') }}</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->label() }}</option>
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
                <x-field :label="__('crm.settings.password')" :hint="__('crm.settings.password_hint')" :error="$errors->first('password')">
                    <input type="password" wire:model="password" class="input" dir="ltr">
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

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.common.email') }}</th>
                        <th>{{ __('crm.settings.role') }}</th>
                        <th>{{ __('crm.settings.team') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="font-medium">{{ $user->name }}</td>
                            <td dir="ltr" class="text-xs">{{ $user->email }}</td>
                            <td><span class="badge-indigo">{{ $user->roles->first()?->label() ?? '-' }}</span></td>
                            <td>{{ $user->team?->name ?? '-' }}</td>
                            <td><span class="badge-{{ $user->is_active ? 'emerald' : 'slate' }}">{{ $user->is_active ? __('crm.common.active') : __('crm.common.inactive') }}</span></td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $user->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                    <button type="button" wire:click="toggleActive({{ $user->id }})" class="btn-ghost btn-sm">{{ $user->is_active ? __('crm.admin.suspend') : __('crm.admin.activate') }}</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
