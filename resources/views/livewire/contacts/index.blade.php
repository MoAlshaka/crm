<div>
    <x-page-header :title="__('crm.contacts.title')">
        @can('contacts.create')
            <a href="{{ route('contacts.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.contacts.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="company" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.company') }}</option>
                @foreach ($companies as $companyOption)
                    <option value="{{ $companyOption->id }}">{{ $companyOption->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="owner" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                <option value="active">{{ __('crm.common.active') }}</option>
                <option value="inactive">{{ __('crm.common.inactive') }}</option>
            </select>
            <div class="flex gap-2">
                <select wire:model.live="customField" class="input">
                    <option value="">{{ __('crm.settings.custom_fields') }}</option>
                    @foreach ($customFields as $field)
                        <option value="{{ $field->id }}">{{ $field->label() }}</option>
                    @endforeach
                </select>
                @if ($customField)
                    <input type="text" wire:model.live.debounce.400ms="customValue" class="input" placeholder="{{ __('crm.common.filter') }}">
                @endif
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.contacts.full_name') }}</th>
                        <th>{{ __('crm.common.company') }}</th>
                        <th>{{ __('crm.common.email') }}</th>
                        <th>{{ __('crm.common.phone') }}</th>
                        <th>{{ __('crm.common.owner') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contacts as $contact)
                        <tr wire:key="contact-{{ $contact->id }}">
                            <td>
                                <a href="{{ route('contacts.show', $contact) }}" class="font-medium text-indigo-600 hover:underline">{{ $contact->fullName() }}</a>
                                <p class="text-[11px] text-slate-500">{{ $contact->job_title }}</p>
                            </td>
                            <td>{{ $contact->company?->name ?? '-' }}</td>
                            <td dir="ltr" class="text-xs">{{ $contact->email ?? '-' }}</td>
                            <td dir="ltr" class="text-xs">{{ $contact->phone ?? $contact->mobile ?? '-' }}</td>
                            <td>{{ $contact->owner?->name ?? '-' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @can('contacts.edit')
                                        <a href="{{ route('contacts.edit', $contact) }}" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</a>
                                    @endcan
                                    @can('contacts.delete')
                                        <button type="button" wire:click="delete({{ $contact->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty :message="__('crm.contacts.empty')" icon="user" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $contacts->links() }}</div>
    </div>
</div>
