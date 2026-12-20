<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function label(): string
    {
        return __('crm.inbox.message_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'slate',
            self::Sent => 'sky',
            self::Delivered => 'emerald',
            self::Read => 'indigo',
            self::Failed => 'rose',
        };
    }
}
