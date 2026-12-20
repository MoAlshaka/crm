<div>
    <x-page-header :title="__('crm.admin.companies')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.admin.new_company') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ __('crm.admin.new_company') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model.live.debounce.300ms="name" class="input">
                </x-field>
                <x-field :label="__('crm.settings.key')" required :error="$errors->first('slug')">
                    <input type="text" wire:model="slug" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.plan')">
                    <select wire:model="plan_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.email')" :error="$errors->first('companyEmail')">
                    <input type="email" wire:model="companyEmail" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.phone')">
                    <input type="text" wire:model="companyPhone" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.trial_ends')" :hint="__('crm.common.days') ?? ''">
                    <input type="number" wire:model="trial_days" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.owner_name')" required :error="$errors->first('owner_name')">
                    <input type="text" wire:model="owner_name" class="input">
                </x-field>
                <x-field :label="__('crm.admin.owner_email')" required :error="$errors->first('owner_email')">
                    <input type="email" wire:model="owner_email" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.owner_password')" required :error="$errors->first('owner_password')">
                    <input type="text" wire:model="owner_password" class="input" dir="ltr">
                </x-field>
                <div class="flex gap-2 md:col-span-3">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="statusFilter" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                <option value="trial">{{ __('crm.admin.trial') }}</option>
                <option value="active">{{ __('crm.admin.active') }}</option>
                <option value="suspended">{{ __('crm.admin.suspended') }}</option>
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.admin.plan') }}</th>
                        <th>{{ __('crm.admin.users_count') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th>{{ __('crm.common.created_at') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tenants as $tenant)
                        <tr wire:key="tenant-{{ $tenant->id }}">
                            <td>
                                <p class="font-medium text-slate-800">{{ $tenant->name }}</p>
                                <p class="text-[11px] text-slate-500" dir="ltr">{{ $tenant->slug }}</p>
                            </td>
                            <td>{{ $tenant->plan?->name ?? '-' }}</td>
                            <td>{{ $tenant->users_count }}</td>
                            <td>
                                <span class="badge-{{ ['active' => 'emerald', 'trial' => 'amber', 'suspended' => 'rose'][$tenant->status] ?? 'slate' }}">
                                    {{ __('crm.admin.'.$tenant->status) }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-500">{{ $tenant->created_at?->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="toggleStatus({{ $tenant->id }})" class="btn-ghost btn-sm">
                                        {{ $tenant->status === 'suspended' ? __('crm.admin.activate') : __('crm.admin.suspend') }}
                                    </button>
                                    <button type="button" wire:click="delete({{ $tenant->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty :message="__('crm.common.no_results')" icon="building" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $tenants->links() }}</div>
    </div>
</div>
