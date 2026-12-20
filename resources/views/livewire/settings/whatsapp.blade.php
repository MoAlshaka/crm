<div>
    <x-page-header :title="__('crm.whatsapp.title')" :subtitle="__('crm.whatsapp.subtitle')" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">{{ __('crm.whatsapp.channel') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-2">
                <x-field :label="__('crm.whatsapp.display_phone')" :hint="__('crm.whatsapp.display_phone_hint')">
                    <input type="text" wire:model="display_phone" class="input" dir="ltr" placeholder="+20 100 000 0000">
                </x-field>
                <x-field :label="__('crm.whatsapp.phone_number_id')" :hint="__('crm.whatsapp.phone_number_id_hint')">
                    <input type="text" wire:model="phone_number_id" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.whatsapp.business_account_id')">
                    <input type="text" wire:model="business_account_id" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model="status" class="input">
                        @foreach ($statuses as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
                <div class="md:col-span-2">
                    <x-field :label="__('crm.whatsapp.access_token')" :hint="__('crm.whatsapp.access_token_hint')">
                        <input type="password" wire:model="access_token" class="input" dir="ltr" autocomplete="new-password">
                    </x-field>
                    @if ($hasToken)
                        <p class="hint text-emerald-600">{{ __('crm.whatsapp.token_saved') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">{{ __('crm.whatsapp.webhook') }}</h2></div>
            <div class="card-body space-y-3 text-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ __('crm.whatsapp.webhook_url') }}</p>
                    <p class="break-all rounded-lg bg-slate-50 px-2 py-1 font-mono text-xs" dir="ltr">{{ $webhookUrl ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('crm.whatsapp.verify_token') }}</p>
                    <p class="break-all rounded-lg bg-slate-50 px-2 py-1 font-mono text-xs" dir="ltr">{{ $verify_token ?: '—' }}</p>
                </div>
                @if ($channel)
                    <button type="button" wire:click="regenerateToken" wire:confirm="{{ __('crm.whatsapp.confirm_regenerate') }}" class="btn-secondary btn-sm">
                        {{ __('crm.whatsapp.regenerate') }}
                    </button>
                @endif
                <p class="text-xs text-slate-500">{{ __('crm.whatsapp.webhook_hint') }}</p>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">{{ __('crm.whatsapp.behaviour') }}</h2></div>
            <div class="card-body space-y-3">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="autoCreateContact" class="mt-1 rounded border-slate-300">
                    <span>
                        <span class="font-medium">{{ __('crm.whatsapp.auto_create_contact') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('crm.whatsapp.auto_create_contact_hint') }}</span>
                    </span>
                </label>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="autoCreateLead" class="mt-1 rounded border-slate-300">
                    <span>
                        <span class="font-medium">{{ __('crm.whatsapp.auto_create_lead') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('crm.whatsapp.auto_create_lead_hint') }}</span>
                    </span>
                </label>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="allowNegativeStock" class="mt-1 rounded border-slate-300">
                    <span>
                        <span class="font-medium">{{ __('crm.whatsapp.allow_negative_stock') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('crm.whatsapp.allow_negative_stock_hint') }}</span>
                    </span>
                </label>
                <x-field :label="__('crm.whatsapp.country_code')" :hint="__('crm.whatsapp.country_code_hint')">
                    <input type="text" wire:model="countryCode" class="input !w-24" dir="ltr" maxlength="2">
                </x-field>
                <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
            </div>
        </div>
    </div>
</div>
