<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderCalculator;
use App\Services\Orders\OrderNumberGenerator;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an order with one or many line items.
 *
 * The old WhatsApp CRM screen only allowed a single line item; this action
 * (and the screen built on it) takes a list.
 */
class CreateOrderAction
{
    public function __construct(
        protected OrderCalculator $calculator,
        protected OrderNumberGenerator $numbers,
        protected TenantContext $context,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $actor = null): Order
    {
        $items = $data['items'] ?? [];

        if (! is_array($items) || $items === []) {
            throw ValidationException::withMessages([
                'items' => [__('crm.orders.items_required')],
            ]);
        }

        $tenant = $this->context->tenant();
        $tenantId = $tenant?->id ?? $actor?->tenant_id;

        if (! $tenantId) {
            throw new \RuntimeException('No tenant context when creating an order.');
        }

        return DB::transaction(function () use ($data, $items, $actor, $tenant, $tenantId) {
            $contact = Contact::query()->find($data['contact_id'] ?? null);

            if (! $contact) {
                throw ValidationException::withMessages([
                    'contact_id' => [__('crm.orders.contact_not_found')],
                ]);
            }

            $resolved = [];
            $calculation = [];

            foreach (array_values($items) as $index => $row) {
                $quantity = (int) ($row['quantity'] ?? 1);

                if ($quantity < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => [__('crm.orders.quantity_invalid')],
                    ]);
                }

                $product = ! empty($row['product_id'])
                    ? Product::query()->find($row['product_id'])
                    : null;

                if (! empty($row['product_id']) && ! $product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => [__('crm.orders.product_not_found')],
                    ]);
                }

                $unitPrice = $this->decimal($row['unit_price'] ?? $product?->price ?? 0);
                $discount = $this->decimal($row['discount'] ?? 0);
                $tax = $this->decimal($row['tax'] ?? 0);
                $name = trim((string) ($row['product_name'] ?? $product?->name ?? ''));

                if ($name === '') {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_name" => [__('crm.orders.product_name_required')],
                    ]);
                }

                $calculation[] = [
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'tax' => $tax,
                ];

                $resolved[] = [
                    'product' => $product,
                    'product_name' => $name,
                    'sku' => $product?->sku,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $this->calculator->lineTotal($unitPrice, $quantity, $discount, $tax),
                ];
            }

            $totals = $this->calculator->calculate(
                $calculation,
                $data['discount_total'] ?? 0,
                $data['shipping_total'] ?? 0,
            );

            $status = $data['status'] ?? OrderStatus::Draft->value;
            $status = $status instanceof OrderStatus ? $status : (OrderStatus::tryFrom((string) $status) ?? OrderStatus::Draft);

            if (! in_array($status, [OrderStatus::Draft, OrderStatus::Pending], true)) {
                $status = OrderStatus::Draft;
            }

            $order = Order::query()->create([
                'tenant_id' => $tenantId,
                'number' => $this->numbers->generate($tenant ?? $contact->tenant),
                'contact_id' => $contact->id,
                'conversation_id' => $data['conversation_id'] ?? null,
                'message_id' => $data['message_id'] ?? null,
                'status' => $status,
                'source' => $data['source'] ?? 'manual',
                'currency' => $data['currency'] ?? ($tenant?->currency ?? 'EGP'),
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'shipping_total' => $this->decimal($data['shipping_total'] ?? 0),
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'created_by' => $actor?->id,
                'assigned_to' => $data['assigned_to'] ?? $actor?->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($resolved as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']?->id,
                    'product_name' => $line['product_name'],
                    'sku' => $line['sku'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'discount' => $line['discount'],
                    'tax' => $line['tax'],
                    'total' => $line['total'],
                ]);
            }

            OrderStatusHistory::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => $status->value,
                'changed_by' => $actor?->id,
                'reason' => ($data['source'] ?? 'manual') === 'api' ? 'api' : null,
            ]);

            return $order->load(['contact', 'items', 'assignee', 'creator']);
        });
    }

    protected function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
