<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return __('crm.orders.statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Pending => 'amber',
            self::Confirmed => 'sky',
            self::Processing => 'indigo',
            self::Ready => 'indigo',
            self::OutForDelivery => 'sky',
            self::Delivered => 'emerald',
            self::Cancelled => 'rose',
            self::Returned => 'rose',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled, self::Returned], true);
    }

    /** Statuses in which the ordered stock is held for the customer. */
    public function holdsStock(): bool
    {
        return in_array($this, [
            self::Confirmed,
            self::Processing,
            self::Ready,
            self::OutForDelivery,
        ], true);
    }

    /** @return array<int, self> */
    public static function fulfillmentFlow(): array
    {
        return [
            self::Pending,
            self::Confirmed,
            self::Processing,
            self::Ready,
            self::OutForDelivery,
            self::Delivered,
        ];
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
