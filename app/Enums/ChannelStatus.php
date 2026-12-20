<?php

namespace App\Enums;

enum ChannelStatus: string
{
    case Pending = 'pending';
    case Connected = 'connected';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return __('crm.whatsapp.statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Connected => 'emerald',
            self::Disconnected => 'rose',
        };
    }
}
