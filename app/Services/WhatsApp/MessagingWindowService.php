<?php

namespace App\Services\WhatsApp;

use App\Models\Conversation;
use Illuminate\Support\Carbon;

class MessagingWindowService
{
    public function canSendFreeformReply(Conversation $conversation): bool
    {
        if ($conversation->last_inbound_at === null) {
            return false;
        }

        return $conversation->last_inbound_at->greaterThan(now()->subHours($this->windowHours()));
    }

    public function windowExpiresAt(Conversation $conversation): ?Carbon
    {
        if ($conversation->last_inbound_at === null) {
            return null;
        }

        return $conversation->last_inbound_at->copy()->addHours($this->windowHours());
    }

    public function windowHours(): int
    {
        return (int) config('whatsapp.messaging_window_hours', 24);
    }
}
