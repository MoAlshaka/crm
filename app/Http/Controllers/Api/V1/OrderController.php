<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeAny($request, ['orders.view']);

        $query = Order::query()->with(['contact', 'items', 'assignee']);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('number', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($q) => $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        if ($status = (string) $request->query('status')) {
            $query->where('status', $status);
        }

        if ($contactId = $request->integer('contact_id')) {
            $query->where('contact_id', $contactId);
        }

        return OrderResource::collection(
            $query->latest('id')->paginate(min((int) $request->integer('per_page', 15) ?: 15, 100))
        );
    }

    public function store(Request $request, CreateOrderAction $action): JsonResponse
    {
        $this->authorizeAny($request, ['orders.create']);

        $tenantId = app(TenantContext::class)->id();

        $data = $request->validate([
            'contact_id' => ['required', 'integer', Rule::exists('contacts', 'id')->where('tenant_id', $tenantId)],
            'conversation_id' => ['nullable', 'integer', Rule::exists('conversations', 'id')->where('tenant_id', $tenantId)],
            'message_id' => ['nullable', 'integer', Rule::exists('messages', 'id')->where('tenant_id', $tenantId)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'status' => ['nullable', Rule::in([OrderStatus::Draft->value, OrderStatus::Pending->value])],
            'currency' => ['nullable', 'string', 'size:3'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'shipping_total' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.product_name' => ['nullable', 'string', 'max:180'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['source'] = 'api';

        $order = $action->execute($data, $request->user());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->authorizeAny($request, ['orders.view']);

        return new OrderResource($order->load(['contact', 'items', 'assignee', 'creator', 'statusHistories']));
    }

    public function changeStatus(Request $request, Order $order, ChangeOrderStatusAction $action): OrderResource
    {
        $this->authorizeAny($request, ['orders.change_status']);

        $data = $request->validate([
            'status' => ['required', Rule::in(OrderStatus::values())],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $action->execute($order, OrderStatus::from($data['status']), $request->user(), $data['reason'] ?? null);

        return new OrderResource($order);
    }

    public function cancel(Request $request, Order $order, CancelOrderAction $action): OrderResource
    {
        $this->authorizeAny($request, ['orders.change_status']);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        return new OrderResource($action->execute($order, $request->user(), $data['reason'] ?? null));
    }

    /**
     * @param  array<int, string>  $permissions
     */
    protected function authorizeAny(Request $request, array $permissions): void
    {
        $user = $request->user();

        foreach ($permissions as $permission) {
            if ($user && $user->can($permission)) {
                return;
            }
        }

        abort(403, 'This token is not allowed to do that.');
    }
}
