<div>
    <x-page-header :title="$lead->name" :subtitle="$lead->company_name">
        <a href="{{ route('leads.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @if ($lead->status !== 'converted')
            @can('leads.convert')
                <button type="button" wire:click="convert" wire:confirm="{{ __('crm.leads.convert_confirm') }}" class="btn-primary">{{ __('crm.leads.convert') }}</button>
            @endcan
        @endif
        @can('leads.edit')
            <a href="{{ route('leads.edit', $lead) }}" class="btn-secondary">{{ __('crm.common.edit') }}</a>
        @endcan
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">{{ __('crm.common.details') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ([
                    ['label' => __('crm.common.status'), 'value' => __('crm.lead_status.'.$lead->status)],
                    ['label' => __('crm.leads.stage'), 'value' => $lead->stage?->name ?? '-'],
                    ['label' => __('crm.common.email'), 'value' => $lead->email ?? '-'],
                    ['label' => __('crm.common.phone'), 'value' => $lead->phone ?? '-'],
                    ['label' => __('crm.common.value'), 'value' => $lead->value ? money($lead->value) : '-'],
                    ['label' => __('crm.leads.score'), 'value' => $lead->score],
                    ['label' => __('crm.common.owner'), 'value' => $lead->owner?->name ?? '-'],
                    ['label' => __('crm.leads.expected_close'), 'value' => $lead->expected_close_date?->format('Y-m-d') ?? '-'],
                    ['label' => __('crm.common.source'), 'value' => $lead->source ?? '-'],
                    ['label' => __('crm.common.created_at'), 'value' => $lead->created_at?->format('Y-m-d H:i')],
                ] as $item)
                    <div>
                        <p class="text-xs text-slate-500">{{ $item['label'] }}</p>
                        <p class="text-sm font-medium text-slate-800">{{ $item['value'] }}</p>
                    </div>
                @endforeach

                @foreach ($customValues as $customValue)
                    <div>
                        <p class="text-xs text-slate-500">{{ $customValue['label'] }}</p>
                        <p class="text-sm font-medium text-slate-800">{{ $customValue['value'] }}</p>
                    </div>
                @endforeach

                @if ($lead->notes)
                    <div class="sm:col-span-2">
                        <p class="text-xs text-slate-500">{{ __('crm.common.notes') }}</p>
                        <p class="whitespace-pre-line text-sm text-slate-700">{{ $lead->notes }}</p>
                    </div>
                @endif

                @if ($lead->status === 'converted')
                    <div class="sm:col-span-2 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                        {{ __('crm.leads.converted_to') }}:
                        @if ($lead->converted_contact_id)
                            <a href="{{ route('contacts.show', $lead->converted_contact_id) }}" class="underline">{{ __('crm.entities.contact') }}</a>
                        @endif
                        @if ($lead->converted_company_id)
                            · <a href="{{ route('companies.show', $lead->converted_company_id) }}" class="underline">{{ __('crm.entities.company') }}</a>
                        @endif
                        @if ($lead->converted_deal_id)
                            · <a href="{{ route('deals.edit', $lead->converted_deal_id) }}" class="underline">{{ __('crm.entities.deal') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <livewire:activities.timeline record-type="lead" :record-id="$lead->id" :key="'timeline-lead-'.$lead->id" />
        </div>
    </div>
</div>
