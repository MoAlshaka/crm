<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use Illuminate\Validation\ValidationException;

class OrderStatusTransitionService
{
    /** @var array<string, array<int, OrderStatus>> */
    public const TRANSITIONS = [
        'draft' => [OrderStatus::Pending, OrderStatus::Cancelled],
        'pending' => [OrderStatus::Confirmed, OrderStatus::Cancelled],
        'confirmed' => [OrderStatus::Processing, OrderStatus::Cancelled],
        'processing' => [OrderStatus::Ready, OrderStatus::Cancelled],
        'ready' => [OrderStatus::OutForDelivery, OrderStatus::Cancelled],
        'out_for_delivery' => [OrderStatus::Delivered, OrderStatus::Cancelled],
        'delivered' => [OrderStatus::Returned],
        'cancelled' => [],
        'returned' => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value] ?? [], true);
    }

    public function assertCanTransition(OrderStatus $from, OrderStatus $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw ValidationException::withMessages([
                'status' => [__('crm.orders.invalid_status_transition', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ])],
            ]);
        }
    }

    /** @return array<int, OrderStatus> */
    public function allowedFrom(OrderStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }
}
