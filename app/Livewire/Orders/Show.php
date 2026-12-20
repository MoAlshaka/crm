<?php

namespace App\Livewire\Orders;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    public Order $order;

    public string $reason = '';

    public function mount(Order $order): void
    {
        abort_unless(auth()->user()?->can('orders.view'), 403);

        $this->order = $order->load(['contact', 'items', 'assignee', 'creator', 'conversation', 'statusHistories.changedBy']);
    }

    public function changeStatus(string $status, ChangeOrderStatusAction $action): void
    {
        abort_unless(auth()->user()?->can('orders.change_status'), 403);

        $target = OrderStatus::tryFrom($status);

        if (! $target) {
            return;
        }

        try {
            $this->order = $action->execute($this->order, $target, auth()->user(), $this->reason ?: null);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('status', $messages[0]);
            }

            return;
        }

        $this->reason = '';
        $this->order->load(['contact', 'items', 'assignee', 'creator', 'conversation', 'statusHistories.changedBy']);
        $this->dispatch('toast', message: __('crm.orders.status_updated'));
    }

    public function cancel(CancelOrderAction $action): void
    {
        abort_unless(auth()->user()?->can('orders.change_status'), 403);

        try {
            $this->order = $action->execute($this->order, auth()->user(), $this->reason ?: null);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('status', $messages[0]);
            }

            return;
        }

        $this->reason = '';
        $this->order->load(['contact', 'items', 'assignee', 'creator', 'conversation', 'statusHistories.changedBy']);
        $this->dispatch('toast', message: __('crm.orders.status_updated'));
    }

    public function render()
    {
        $transitions = app(OrderStatusTransitionService::class);

        return view('livewire.orders.show', [
            'allowed' => $transitions->allowedFrom($this->order->status),
        ])->title(__('crm.orders.order').' '.$this->order->number);
    }
}
