<div>
    <x-page-header :title="__('crm.settings.roles')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.settings.new_role') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $roleId ? __('crm.common.edit') : __('crm.settings.new_role') }}</h2></div>
            <div class="card-body space-y-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <x-field :label="__('crm.settings.key')" required :error="$errors->first('name')" :hint="'a-z, 0-9, _'">
                        <input type="text" wire:model="name" class="input" dir="ltr">
                    </x-field>
                    <x-field :label="__('crm.settings.label_ar')" required :error="$errors->first('label_ar')">
                        <input type="text" wire:model="label_ar" class="input">
                    </x-field>
                </div>

                <div>
                    <p class="section-title mb-2">{{ __('crm.settings.permissions') }}</p>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($groups as $group => $items)
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('crm.permission_groups.'.$group) === 'crm.permission_groups.'.$group ? $group : __('crm.permission_groups.'.$group) }}</p>
                                @foreach ($items as $permission)
                                    <label class="flex items-center gap-2 py-0.5 text-sm text-slate-700">
                                        <input type="checkbox" wire:model="permissions" value="{{ $permission }}" class="rounded border-slate-300">
                                        <span dir="ltr" class="text-xs">{{ $permission }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="card overflow-hidden">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('crm.common.name') }}</th>
                    <th>{{ __('crm.settings.permissions') }}</th>
                    <th>{{ __('crm.nav.users') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr wire:key="role-{{ $role->id }}">
                        <td>
                            <p class="font-medium">{{ $role->label() }}</p>
                            <p class="text-[11px] text-slate-500" dir="ltr">{{ $role->name }}</p>
                        </td>
                        <td><span class="badge-indigo">{{ $role->permissions_count }}</span></td>
                        <td>{{ $role->users_count }}</td>
                        <td class="text-end">
                            <div class="flex justify-end gap-1">
                                <button type="button" wire:click="edit({{ $role->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                @unless ($role->is_system)
                                    <button type="button" wire:click="delete({{ $role->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
