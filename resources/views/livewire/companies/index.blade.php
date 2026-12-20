<div>
    <x-page-header :title="__('crm.companies.title')">
        @can('companies.create')
            <a href="{{ route('companies.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.companies.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="owner" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="industry" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.industry') }}</option>
                @foreach ($industries as $industryOption)
                    <option value="{{ $industryOption }}">{{ $industryOption }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.common.industry') }}</th>
                        <th>{{ __('crm.common.phone') }}</th>
                        <th>{{ __('crm.companies.contacts_count') }}</th>
                        <th>{{ __('crm.companies.deals_count') }}</th>
                        <th>{{ __('crm.common.owner') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companies as $company)
                        <tr wire:key="company-{{ $company->id }}">
                            <td>
                                <a href="{{ route('companies.show', $company) }}" class="font-medium text-indigo-600 hover:underline">{{ $company->name }}</a>
                                <p class="text-[11px] text-slate-500">{{ $company->city }}</p>
                            </td>
                            <td>{{ $company->industry ?? '-' }}</td>
                            <td dir="ltr" class="text-xs">{{ $company->phone ?? '-' }}</td>
                            <td>{{ $company->contacts_count }}</td>
                            <td>{{ $company->deals_count }}</td>
                            <td>{{ $company->owner?->name ?? '-' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @can('companies.edit')
                                        <a href="{{ route('companies.edit', $company) }}" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</a>
                                    @endcan
                                    @can('companies.delete')
                                        <button type="button" wire:click="delete({{ $company->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty :message="__('crm.companies.empty')" icon="building" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $companies->links() }}</div>
    </div>
</div>
