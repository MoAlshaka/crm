<div>
    <x-page-header :title="$company->name" :subtitle="$company->industry">
        <a href="{{ route('companies.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
        @can('companies.edit')
            <a href="{{ route('companies.edit', $company) }}" class="btn-primary">{{ __('crm.common.edit') }}</a>
        @endcan
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.common.details') }}</h2></div>
                <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['label' => __('crm.common.phone'), 'value' => $company->phone ?? '-'],
                        ['label' => __('crm.common.email'), 'value' => $company->email ?? '-'],
                        ['label' => __('crm.common.website'), 'value' => $company->website ?? '-'],
                        ['label' => __('crm.companies.tax_number'), 'value' => $company->tax_number ?? '-'],
                        ['label' => __('crm.common.city'), 'value' => $company->city ?? '-'],
                        ['label' => __('crm.common.address'), 'value' => $company->address ?? '-'],
                        ['label' => __('crm.companies.employees'), 'value' => $company->employees_count ?? '-'],
                        ['label' => __('crm.common.owner'), 'value' => $company->owner?->name ?? '-'],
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
                <div class="card-header">
                    <h2 class="card-title">{{ __('crm.contacts.title') }}</h2>
                    @can('contacts.create')
                        <a href="{{ route('contacts.create') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('crm.contacts.new') }}</a>
                    @endcan
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($contacts as $contact)
                        <div class="flex items-center justify-between px-5 py-3 text-sm">
                            <a href="{{ route('contacts.show', $contact) }}" class="font-medium text-indigo-600 hover:underline">{{ $contact->fullName() }}</a>
                            <span class="text-xs text-slate-500" dir="ltr">{{ $contact->email }}</span>
                        </div>
                    @empty
                        <x-empty :message="__('crm.contacts.empty')" icon="user" />
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.deals.title') }}</h2></div>
                <div class="divide-y divide-slate-100">
                    @forelse ($deals as $deal)
                        <div class="flex items-center justify-between px-5 py-3 text-sm">
                            <a href="{{ route('deals.edit', $deal) }}" class="font-medium text-indigo-600 hover:underline">{{ $deal->title }}</a>
                            <span class="text-slate-600">{{ $deal->stage?->name }} · {{ money($deal->value) }}</span>
                        </div>
                    @empty
                        <x-empty :message="__('crm.deals.empty')" icon="briefcase" />
                    @endforelse
                </div>
            </div>
        </div>

        <livewire:activities.timeline record-type="company" :record-id="$company->id" :key="'timeline-company-'.$company->id" />
    </div>
</div>
