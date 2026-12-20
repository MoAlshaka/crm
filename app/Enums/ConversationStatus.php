<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Closed = 'closed';

    public function label(): string
    {
        return __('crm.inbox.statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'emerald',
            self::Pending => 'amber',
            self::Closed => 'slate',
        };
    }
}
