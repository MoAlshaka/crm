<?php

namespace App\Models;

use App\Enums\ChannelStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Channel extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'provider',
        'phone_number_id',
        'business_account_id',
        'display_phone',
        'verify_token',
        'status',
        'connected_at',
    ];

    protected $casts = [
        'status' => ChannelStatus::class,
        'connected_at' => 'datetime',
    ];

    public function credentials(): HasOne
    {
        return $this->hasOne(ChannelCredential::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(WebhookEvent::class);
    }

    public function isConnected(): bool
    {
        return $this->status === ChannelStatus::Connected;
    }

    public function webhookUrl(): string
    {
        return url('/api/v1/webhooks/whatsapp/'.$this->getKey());
    }
}
