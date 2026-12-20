<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Orders\InventoryService;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Support\Facades\DB;

class ChangeOrderStatusAction
{
    public function __construct(
        protected OrderStatusTransitionService $transitions,
        protected InventoryService $inventory,
    ) {}

    public function execute(Order $order, OrderStatus $newStatus, ?User $actor = null, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actor, $reason) {
            $oldStatus = $order->status;

            $this->transitions->assertCanTransition($oldStatus, $newStatus);

            if ($newStatus === OrderStatus::Confirmed) {
                $this->inventory->reserveForOrder($order);
            }

            if ($newStatus === OrderStatus::Cancelled && $order->fresh()->stock_reserved) {
                $this->inventory->releaseForOrder($order);
            }

            $order->forceFill(['status' => $newStatus])->save();

            OrderStatusHistory::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'old_status' => $oldStatus->value,
                'new_status' => $newStatus->value,
                'changed_by' => $actor?->id,
                'reason' => $reason,
            ]);

            return $order->fresh(['contact', 'items', 'assignee', 'creator', 'statusHistories']);
        });
    }
}
