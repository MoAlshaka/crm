<div>
    <x-page-header :title="__('crm.quotes.title')">
        @can('quotes.create')
            <a href="{{ route('quotes.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.quotes.new') }}</a>
        @endcan
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="status" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                @foreach (\App\Models\Quote::STATUSES as $status)
                    <option value="{{ $status }}">{{ __('crm.quote_status.'.$status) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.quotes.number') }}</th>
                        <th>{{ __('crm.common.company') }}</th>
                        <th>{{ __('crm.quotes.issue_date') }}</th>
                        <th>{{ __('crm.quotes.valid_until') }}</th>
                        <th>{{ __('crm.common.total') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quotes as $quote)
                        <tr wire:key="quote-{{ $quote->id }}">
                            <td class="font-medium text-slate-800">{{ $quote->number }}</td>
                            <td>{{ $quote->company?->name ?? $quote->contact?->fullName() ?? '-' }}</td>
                            <td>{{ $quote->issue_date?->format('Y-m-d') }}</td>
                            <td>{{ $quote->valid_until?->format('Y-m-d') ?? '-' }}</td>
                            <td class="font-semibold">{{ money($quote->total, $quote->currency) }}</td>
                            <td>
                                <span class="badge-{{ ['draft' => 'slate', 'sent' => 'sky', 'accepted' => 'emerald', 'rejected' => 'rose', 'expired' => 'amber'][$quote->status] ?? 'slate' }}">
                                    {{ __('crm.quote_status.'.$quote->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="flex flex-wrap justify-end gap-1">
                                    <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="btn-ghost btn-sm">{{ __('crm.quotes.pdf') }}</a>
                                    @can('quotes.edit')
                                        <a href="{{ route('quotes.edit', $quote) }}" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</a>
                                        @if ($quote->status === 'draft')
                                            <button type="button" wire:click="markStatus({{ $quote->id }}, 'sent')" class="btn-ghost btn-sm">{{ __('crm.quotes.mark_sent') }}</button>
                                        @endif
                                        @if (in_array($quote->status, ['draft', 'sent']))
                                            <button type="button" wire:click="markStatus({{ $quote->id }}, 'accepted')" class="btn-ghost btn-sm text-emerald-600">{{ __('crm.quotes.mark_accepted') }}</button>
                                        @endif
                                    @endcan
                                    @can('quotes.delete')
                                        <button type="button" wire:click="delete({{ $quote->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty :message="__('crm.quotes.empty')" icon="doc" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $quotes->links() }}</div>
    </div>
</div>
