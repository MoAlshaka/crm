<div>
    <x-page-header :title="$contact ? __('crm.contacts.edit') : __('crm.contacts.new')">
        <a href="{{ route('contacts.index') }}" class="btn-secondary">{{ __('crm.common.back') }}</a>
    </x-page-header>

    @if (! empty($duplicates))
        <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4">
            <p class="text-sm font-semibold text-amber-800">{{ __('crm.duplicates.warning') }}</p>
            <ul class="mt-2 space-y-1 text-sm text-amber-700">
                @foreach ($duplicates as $duplicate)
                    <li><a href="{{ $duplicate['url'] }}" class="underline">{{ $duplicate['label'] }}</a> — {{ $duplicate['reason'] }}</li>
                @endforeach
            </ul>
            <label class="mt-3 flex items-center gap-2 text-sm font-medium text-amber-900">
                <input type="checkbox" wire:model="duplicateAck" class="rounded border-amber-400">
                {{ __('crm.duplicates.confirm') }}
            </label>
        </div>
    @endif

    <form wire:submit="save" class="space-y-4">
        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.contacts.singular') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.contacts.first_name')" required :error="$errors->first('first_name')">
                    <input type="text" wire:model="first_name" class="input">
                </x-field>
                <x-field :label="__('crm.contacts.last_name')">
                    <input type="text" wire:model="last_name" class="input">
                </x-field>
                <x-field :label="__('crm.common.job_title')">
                    <input type="text" wire:model="job_title" class="input">
                </x-field>
                <x-field :label="__('crm.common.company')">
                    <select wire:model="company_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.email')" :error="$errors->first('email')">
                    <input type="email" wire:model="email" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.phone')">
                    <input type="text" wire:model="phone" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.mobile')">
                    <input type="text" wire:model="mobile" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.contacts.whatsapp')">
                    <input type="text" wire:model="whatsapp" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.contacts.linkedin')">
                    <input type="text" wire:model="linkedin" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.city')">
                    <input type="text" wire:model="city" class="input">
                </x-field>
                <x-field :label="__('crm.common.country')">
                    <input type="text" wire:model="country" class="input">
                </x-field>
                <x-field :label="__('crm.common.address')">
                    <input type="text" wire:model="address" class="input">
                </x-field>
                <x-field :label="__('crm.contacts.birthdate')">
                    <input type="date" wire:model="birthdate" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.source')">
                    <input type="text" wire:model="source" class="input">
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model="status" class="input">
                        <option value="active">{{ __('crm.common.active') }}</option>
                        <option value="inactive">{{ __('crm.common.inactive') }}</option>
                    </select>
                </x-field>
                <x-field :label="__('crm.common.owner')">
                    <select wire:model="owner_id" class="input">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.team')">
                    <select wire:model="team_id" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" wire:model="do_not_email" class="rounded border-slate-300">
                    {{ __('crm.contacts.do_not_email') }}
                </label>
                <div class="md:col-span-3">
                    <x-field :label="__('crm.common.notes')">
                        <textarea wire:model="notes" rows="3" class="input"></textarea>
                    </x-field>
                </div>
                @include('partials.custom-fields', ['entity' => 'contact'])
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary">{{ __('crm.common.save') }}</button>
            <a href="{{ route('contacts.index') }}" class="btn-secondary">{{ __('crm.common.cancel') }}</a>
        </div>
    </form>
</div>
