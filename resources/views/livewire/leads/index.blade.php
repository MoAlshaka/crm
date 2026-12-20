<div>
    <x-page-header :title="__('crm.leads.title')">
        @can('leads.create')
            <a href="{{ route('leads.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.leads.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-4">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="status" class="input">
                <option value="">{{ __('crm.leads.all_statuses') }}</option>
                @foreach (\App\Models\Lead::STATUSES as $status)
                    <option value="{{ $status }}">{{ __('crm.lead_status.'.$status) }}</option>
                @endforeach
            </select>
            <select wire:model.live="owner" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="source" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.source') }}</option>
                @foreach ($sources as $sourceOption)
                    <option value="{{ $sourceOption }}">{{ $sourceOption }}</option>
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
                        <th>{{ __('crm.leads.company_name') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th>{{ __('crm.common.value') }}</th>
                        <th>{{ __('crm.common.owner') }}</th>
                        <th>{{ __('crm.leads.expected_close') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr wire:key="lead-{{ $lead->id }}">
                            <td>
                                <a href="{{ route('leads.show', $lead) }}" class="font-medium text-indigo-600 hover:underline">{{ $lead->name }}</a>
                                <p class="text-[11px] text-slate-500" dir="ltr">{{ $lead->email ?: $lead->phone }}</p>
                            </td>
                            <td>{{ $lead->company_name ?? '-' }}</td>
                            <td><span class="badge-{{ ['new' => 'sky', 'contacted' => 'amber', 'qualified' => 'indigo', 'unqualified' => 'rose', 'converted' => 'emerald'][$lead->status] ?? 'slate' }}">{{ __('crm.lead_status.'.$lead->status) }}</span></td>
                            <td>{{ $lead->value ? money($lead->value) : '-' }}</td>
                            <td>{{ $lead->owner?->name ?? '-' }}</td>
                            <td>{{ $lead->expected_close_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @if ($lead->status !== 'converted')
                                        @can('leads.convert')
                                            <button type="button" wire:click="convert({{ $lead->id }})" wire:confirm="{{ __('crm.leads.convert_confirm') }}" class="btn-secondary btn-sm">{{ __('crm.leads.convert') }}</button>
                                        @endcan
                                    @endif
                                    @can('leads.edit')
                                        <a href="{{ route('leads.edit', $lead) }}" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</a>
                                    @endcan
                                    @can('leads.delete')
                                        <button type="button" wire:click="delete({{ $lead->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty :message="__('crm.leads.empty')" icon="target" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $leads->links() }}</div>
    </div>
</div>
