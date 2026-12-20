<div>
    <x-page-header :title="$contact->fullName()" :subtitle="$contact->company?->name">
        <a href="{{ route('contacts.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @can('contacts.edit')
            <a href="{{ route('contacts.edit', $contact) }}" class="btn-primary">{{ __('crm.common.edit') }}</a>
        @endcan
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.common.details') }}</h2></div>
                <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['label' => __('crm.common.email'), 'value' => $contact->email ?? '-'],
                        ['label' => __('crm.common.phone'), 'value' => $contact->phone ?? '-'],
                        ['label' => __('crm.common.mobile'), 'value' => $contact->mobile ?? '-'],
                        ['label' => __('crm.contacts.whatsapp'), 'value' => $contact->whatsapp ?? '-'],
                        ['label' => __('crm.common.job_title'), 'value' => $contact->job_title ?? '-'],
                        ['label' => __('crm.common.city'), 'value' => $contact->city ?? '-'],
                        ['label' => __('crm.common.owner'), 'value' => $contact->owner?->name ?? '-'],
                        ['label' => __('crm.common.status'), 'value' => $contact->status === 'active' ? __('crm.common.active') : __('crm.common.inactive')],
                    ] as $item)
                        <div>
                            <p class="text-xs text-slate-500">{{ $item['label'] }}</p>
                            <p class="text-sm font-medium text-slate-800" dir="auto">{{ $item['value'] }}</p>
                        </div>
                    @endforeach
                    @foreach ($customValues as $customValue)
                        <div>
                            <p class="text-xs text-slate-500">{{ $customValue['label'] }}</p>
                            <p class="text-sm font-medium text-slate-800">{{ $customValue['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.deals.title') }}</h2></div>
                <div class="card-body space-y-2">
                    @forelse ($deals as $deal)
                        <div class="flex items-center justify-between text-sm">
                            <a href="{{ route('deals.edit', $deal) }}" class="font-medium text-indigo-600 hover:underline">{{ $deal->title }}</a>
                            <span class="text-slate-600">{{ $deal->stage?->name }} · {{ money($deal->value) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('crm.deals.empty') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('crm.quotes.title') }}</h2></div>
                    <div class="card-body space-y-2 text-sm">
                        @forelse ($quotes as $quote)
                            <div class="flex justify-between">
                                <a href="{{ route('quotes.edit', $quote) }}" class="text-indigo-600 hover:underline">{{ $quote->number }}</a>
                                <span>{{ money($quote->total) }}</span>
                            </div>
                        @empty
                            <p class="text-slate-500">{{ __('crm.quotes.empty') }}</p>
                        @endforelse
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('crm.invoices.title') }}</h2></div>
                    <div class="card-body space-y-2 text-sm">
                        @forelse ($invoices as $invoice)
                            <div class="flex justify-between">
                                <a href="{{ route('invoices.show', $invoice) }}" class="text-indigo-600 hover:underline">{{ $invoice->number }}</a>
                                <span>{{ money($invoice->total) }}</span>
                            </div>
                        @empty
                            <p class="text-slate-500">{{ __('crm.invoices.empty') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <livewire:activities.timeline record-type="contact" :record-id="$contact->id" :key="'timeline-contact-'.$contact->id" />
    </div>
</div>
