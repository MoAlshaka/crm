<div>
    <x-page-header :title="__('crm.admin.plans')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.admin.new_plan') }}</button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $planId ? __('crm.common.edit') : __('crm.admin.new_plan') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model="name" class="input">
                </x-field>
                <x-field :label="__('crm.settings.key')" required :error="$errors->first('code')">
                    <input type="text" wire:model="code" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.price_monthly')">
                    <input type="number" step="0.01" wire:model="price_monthly" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.price_yearly')">
                    <input type="number" step="0.01" wire:model="price_yearly" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.max_users')">
                    <input type="number" wire:model="max_users" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.admin.max_contacts')">
                    <input type="number" wire:model="max_contacts" class="input" dir="ltr">
                </x-field>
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
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('crm.common.name') }}</th>
                    <th>{{ __('crm.admin.price_monthly') }}</th>
                    <th>{{ __('crm.admin.price_yearly') }}</th>
                    <th>{{ __('crm.admin.max_users') }}</th>
                    <th>{{ __('crm.admin.companies') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($plans as $plan)
                    <tr wire:key="plan-{{ $plan->id }}">
                        <td>
                            <p class="font-medium">{{ $plan->name }}</p>
                            <p class="text-[11px] text-slate-500" dir="ltr">{{ $plan->code }}</p>
                        </td>
                        <td>{{ money($plan->price_monthly) }}</td>
                        <td>{{ money($plan->price_yearly) }}</td>
                        <td>{{ $plan->max_users ?? '∞' }}</td>
                        <td>{{ $plan->tenants_count }}</td>
                        <td class="text-end">
                            <div class="flex justify-end gap-1">
                                <button type="button" wire:click="edit({{ $plan->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                <button type="button" wire:click="delete({{ $plan->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
