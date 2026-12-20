<div>
    <x-page-header :title="__('crm.settings.title')" :subtitle="__('crm.settings.company_info')" />

    <form wire:submit="save" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field :label="__('crm.common.name')" required :error="$errors->first('name')">
                    <input type="text" wire:model="name" class="input">
                </x-field>
                <x-field :label="__('crm.admin.company_details')">
                    <input type="text" wire:model="legal_name" class="input">
                </x-field>
                <x-field :label="__('crm.companies.tax_number')">
                    <input type="text" wire:model="tax_number" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.email')" :error="$errors->first('email')">
                    <input type="email" wire:model="email" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.phone')">
                    <input type="text" wire:model="phone" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.website')">
                    <input type="text" wire:model="website" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.address')">
                    <input type="text" wire:model="address" class="input">
                </x-field>
                <x-field :label="__('crm.common.city')">
                    <input type="text" wire:model="city" class="input">
                </x-field>
                <x-field :label="__('crm.common.country')">
                    <input type="text" wire:model="country" class="input">
                </x-field>

                <x-field :label="__('crm.settings.currency')">
                    <select wire:model="currency" class="input">
                        @foreach (['EGP', 'USD', 'EUR', 'SAR', 'AED', 'KWD'] as $currencyOption)
                            <option value="{{ $currencyOption }}">{{ $currencyOption }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.timezone')">
                    <select wire:model="timezone" class="input">
                        @foreach (['Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'UTC', 'Europe/London'] as $tz)
                            <option value="{{ $tz }}">{{ $tz }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.locale')">
                    <select wire:model="locale" class="input">
                        <option value="ar">العربية</option>
                        <option value="en">English</option>
                    </select>
                </x-field>
                <x-field :label="__('crm.settings.invoice_prefix')">
                    <input type="text" wire:model="invoice_prefix" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.settings.quote_prefix')">
                    <input type="text" wire:model="quote_prefix" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.settings.default_tax')" :hint="'%'">
                    <input type="number" step="0.01" wire:model="default_tax_rate" class="input" dir="ltr">
                </x-field>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ __('crm.settings.branding') }}</h2></div>
                <div class="card-body space-y-3">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" class="h-20 rounded-lg border border-slate-200 object-contain p-2" alt="">
                    @elseif ($tenant?->logo_path)
                        <img src="{{ Storage::disk('public')->url($tenant->logo_path) }}" class="h-20 rounded-lg border border-slate-200 object-contain p-2" alt="">
                    @endif
                    <x-field :label="__('crm.settings.logo')" :error="$errors->first('logo')">
                        <input type="file" wire:model="logo" accept="image/*" class="input">
                    </x-field>
                    <p class="hint">{{ __('crm.settings.upload_logo') }}</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn-primary w-full">{{ __('crm.common.save') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>
