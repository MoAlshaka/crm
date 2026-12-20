<?php

namespace App\Actions\WhatsApp;

use App\Enums\ChannelStatus;
use App\Models\Channel;
use App\Models\Tenant;
use Illuminate\Support\Str;

class SaveWhatsAppChannelAction
{
    /**
     * Create or update the tenant's WhatsApp channel. The access token is
     * encrypted at rest; leaving it blank keeps the stored one.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Tenant $tenant, array $data, ?Channel $channel = null): Channel
    {
        $channel ??= Channel::query()->where('tenant_id', $tenant->id)->first();

        $attributes = [
            'tenant_id' => $tenant->id,
            'provider' => $data['provider'] ?? 'meta_cloud',
            'phone_number_id' => $data['phone_number_id'] ?? null,
            'business_account_id' => $data['business_account_id'] ?? null,
            'display_phone' => $data['display_phone'] ?? null,
            'status' => $data['status'] ?? ChannelStatus::Pending,
        ];

        if ($channel) {
            if (empty($channel->verify_token)) {
                $attributes['verify_token'] = $this->token();
            }

            $channel->fill($attributes);
        } else {
            $attributes['verify_token'] = $this->token();
            $channel = new Channel($attributes);
        }

        if (($attributes['status'] ?? null) === ChannelStatus::Connected && ! $channel->connected_at) {
            $channel->connected_at = now();
        }

        $channel->save();

        $token = trim((string) ($data['access_token'] ?? ''));

        if ($token !== '') {
            $credential = $channel->credentials()->firstOrNew([]);
            $credential->channel_id = $channel->id;
            $credential->storeAccessToken($token);
            $credential->save();
        }

        return $channel->refresh();
    }

    public function token(): string
    {
        return 'wa_'.Str::random(40);
    }
}
