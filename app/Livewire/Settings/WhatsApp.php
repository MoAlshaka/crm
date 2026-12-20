<?php

namespace App\Livewire\Settings;

use App\Actions\WhatsApp\SaveWhatsAppChannelAction;
use App\Enums\ChannelStatus;
use App\Models\Channel;
use App\Services\TenantSettings;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class WhatsApp extends Component
{
    public ?int $channelId = null;

    public string $display_phone = '';

    public ?string $phone_number_id = null;

    public ?string $business_account_id = null;

    public string $access_token = '';

    public string $status = 'pending';

    public string $verify_token = '';

    public bool $autoCreateContact = true;

    public bool $autoCreateLead = false;

    public bool $allowNegativeStock = false;

    public string $countryCode = 'EG';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage'), 403);

        $settings = app(TenantSettings::class);
        $channel = Channel::query()->first();

        if ($channel) {
            $this->channelId = $channel->id;
            $this->display_phone = (string) $channel->display_phone;
            $this->phone_number_id = $channel->phone_number_id;
            $this->business_account_id = $channel->business_account_id;
            $this->status = $channel->status->value;
            $this->verify_token = (string) $channel->verify_token;
        }

        $this->autoCreateContact = $settings->autoCreateContact();
        $this->autoCreateLead = $settings->autoCreateLead();
        $this->allowNegativeStock = $settings->allowNegativeStock();
        $this->countryCode = $settings->countryCode();
    }

    public function save(SaveWhatsAppChannelAction $action): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage'), 403);

        $this->validate([
            'display_phone' => ['nullable', 'string', 'max:32'],
            'phone_number_id' => ['nullable', 'string', 'max:64'],
            'business_account_id' => ['nullable', 'string', 'max:64'],
            'access_token' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:pending,connected,disconnected'],
            'countryCode' => ['required', 'string', 'size:2'],
        ]);

        $channel = $action->execute(current_tenant(), [
            'display_phone' => $this->display_phone,
            'phone_number_id' => $this->phone_number_id,
            'business_account_id' => $this->business_account_id,
            'access_token' => $this->access_token,
            'status' => ChannelStatus::from($this->status),
        ], $this->channelId ? Channel::query()->find($this->channelId) : null);

        $this->channelId = $channel->id;
        $this->verify_token = (string) $channel->verify_token;
        $this->access_token = '';

        app(TenantSettings::class)->put([
            'whatsapp.auto_create_contact' => $this->autoCreateContact,
            'whatsapp.auto_create_lead' => $this->autoCreateLead,
            'whatsapp.country_code' => strtoupper($this->countryCode),
            'inventory.allow_negative_stock' => $this->allowNegativeStock,
        ]);

        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function regenerateToken(SaveWhatsAppChannelAction $action): void
    {
        abort_unless(auth()->user()?->can('whatsapp.manage'), 403);

        $channel = Channel::query()->find($this->channelId);

        if (! $channel) {
            return;
        }

        $channel->forceFill(['verify_token' => $action->token()])->save();
        $this->verify_token = (string) $channel->refresh()->verify_token;

        $this->dispatch('toast', message: __('crm.whatsapp.token_regenerated'));
    }

    public function render()
    {
        $channel = $this->channelId ? Channel::query()->find($this->channelId) : null;

        return view('livewire.settings.whatsapp', [
            'channel' => $channel,
            'webhookUrl' => $channel?->webhookUrl(),
            'hasToken' => (bool) $channel?->credentials,
            'statuses' => ChannelStatus::cases(),
        ])->title(__('crm.whatsapp.title'));
    }
}
