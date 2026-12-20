<?php

namespace App\Models;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'conversation_id',
        'provider_message_id',
        'direction',
        'type',
        'body',
        'payload',
        'status',
        'sender_id',
        'sent_at',
        'delivered_at',
        'read_at',
        'failed_at',
        'error_code',
    ];

    protected $casts = [
        'direction' => MessageDirection::class,
        'type' => MessageType::class,
        'status' => MessageStatus::class,
        'payload' => 'array',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function isInbound(): bool
    {
        return $this->direction === MessageDirection::Inbound;
    }

    public function isTemplate(): bool
    {
        return $this->type === MessageType::Template;
    }
}
