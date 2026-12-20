<?php

namespace App\Livewire\Orders;

use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderCalculator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Form extends Component
{
    public ?Order $order = null;

    public ?string $contactId = '';

    public ?int $conversationId = null;

    public ?int $messageId = null;

    public string $status = 'draft';

    public ?string $shipping = '0';

    public ?string $discount = '0';

    public ?string $notes = '';

    public ?int $assignedTo = null;

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public string $contactSearch = '';

    public function mount(?Order $order = null): void
    {
        abort_unless(auth()->user()?->can($order ? 'orders.edit' : 'orders.create'), 403);

        if ($order && $order->exists) {
            $this->order = $order;
            $this->contactId = (string) $order->contact_id;
            $this->conversationId = $order->conversation_id;
            $this->messageId = $order->message_id;
            $this->status = $order->status->value;
            $this->shipping = (string) $order->shipping_total;
            $this->discount = (string) $order->discount_total;
            $this->notes = $order->notes;
            $this->assignedTo = $order->assigned_to;

            $this->items = $order->items->map(fn (OrderItem $item) => [
                'product_id' => $item->product_id ? (string) $item->product_id : '',
                'product_name' => $item->product_name,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'discount' => (string) $item->discount,
                'tax' => (string) $item->tax,
            ])->all();

            return;
        }

        $this->items = [$this->blankRow()];

        if ($conversationId = request()->integer('conversation')) {
            $conversation = Conversation::query()->with('contact')->find($conversationId);

            if ($conversation) {
                $this->conversationId = $conversation->id;
                $this->contactId = (string) $conversation->contact_id;
                $this->assignedTo = $conversation->assigned_to;
            }
        }

        if ($contactId = request()->integer('contact')) {
            $this->contactId = (string) $contactId;
        }

        $this->assignedTo = $this->assignedTo ?: auth()->id();
    }

    protected function blankRow(): array
    {
        return [
            'product_id' => '',
            'product_name' => '',
            'quantity' => '1',
            'unit_price' => '0',
            'discount' => '0',
            'tax' => '0',
        ];
    }

    public function addItem(): void
    {
        $this->items[] = $this->blankRow();
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);

        if ($this->items === []) {
            $this->items = [$this->blankRow()];
        }
    }

    public function updatedItems($value, $key): void
    {
        // When a product is picked, prefill its name and price.
        if (str_ends_with((string) $key, '.product_id')) {
            $index = (int) explode('.', (string) $key)[0];
            $product = Product::query()->find($value);

            if ($product) {
                $this->items[$index]['product_name'] = $product->name;
                $this->items[$index]['unit_price'] = (string) $product->price;
                $taxRate = (float) $product->tax_rate;
                $line = (float) $product->price * (int) ($this->items[$index]['quantity'] ?? 1);
                $this->items[$index]['tax'] = number_format($line * $taxRate / 100, 2, '.', '');
            }
        }
    }

    public function totals(): array
    {
        $rows = [];
        $discountTotal = 0.0;

        foreach ($this->items as $item) {
            $rows[] = [
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'quantity' => (int) ($item['quantity'] ?? 0),
                'discount' => (float) ($item['discount'] ?? 0),
                'tax' => (float) ($item['tax'] ?? 0),
            ];
            $discountTotal += (float) ($item['discount'] ?? 0);
        }

        return app(OrderCalculator::class)->calculate($rows, (float) $this->discount, (float) $this->shipping);
    }

    public function save(CreateOrderAction $action)
    {
        abort_unless(auth()->user()?->can($this->order ? 'orders.edit' : 'orders.create'), 403);

        $this->validate([
            'contactId' => ['required', 'integer'],
            'status' => ['required', 'in:draft,pending'],
            'shipping' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.product_name' => ['required', 'string', 'max:180'],
        ], [], [
            'contactId' => __('crm.orders.contact'),
            'items.*.quantity' => __('crm.orders.quantity'),
            'items.*.unit_price' => __('crm.orders.unit_price'),
            'items.*.product_name' => __('crm.common.name'),
        ]);

        $contact = Contact::query()->find($this->contactId);

        if (! $contact) {
            $this->addError('contactId', __('crm.orders.contact_not_found'));

            return;
        }

        $payload = [
            'contact_id' => $contact->id,
            'conversation_id' => $this->conversationId,
            'message_id' => $this->messageId,
            'assigned_to' => $this->assignedTo,
            'status' => $this->status,
            'shipping_total' => $this->shipping ?: 0,
            'discount_total' => $this->discount ?: 0,
            'notes' => $this->notes,
            'source' => 'manual',
            'items' => $this->items,
        ];

        if ($this->order) {
            $this->updateExisting($payload);
            $this->dispatch('toast', message: __('crm.common.saved'));

            return $this->redirectRoute('orders.show', ['order' => $this->order->id]);
        }

        $order = $action->execute($payload, auth()->user());

        $this->dispatch('toast', message: __('crm.common.saved'));

        return $this->redirectRoute('orders.show', ['order' => $order->id]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function updateExisting(array $payload): void
    {
        $order = $this->order;

        if (! in_array($order->status, [OrderStatus::Draft, OrderStatus::Pending], true)) {
            $this->addError('status', __('crm.orders.cannot_edit_after_confirm'));

            return;
        }

        DB::transaction(function () use ($order, $payload) {
            $calculator = app(OrderCalculator::class);
            $rows = [];
            $lines = [];

            foreach ($payload['items'] as $item) {
                $product = ! empty($item['product_id']) ? Product::query()->find($item['product_id']) : null;
                $quantity = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $discount = (float) ($item['discount'] ?? 0);
                $tax = (float) ($item['tax'] ?? 0);

                $rows[] = ['unit_price' => $unitPrice, 'quantity' => $quantity, 'discount' => $discount, 'tax' => $tax];
                $lines[] = [
                    'product_id' => $product?->id,
                    'product_name' => $item['product_name'] ?: ($product?->name ?? ''),
                    'sku' => $product?->sku,
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'quantity' => $quantity,
                    'discount' => number_format($discount, 2, '.', ''),
                    'tax' => number_format($tax, 2, '.', ''),
                    'total' => $calculator->lineTotal($unitPrice, $quantity, $discount, $tax),
                ];
            }

            $totals = $calculator->calculate($rows, (float) $payload['discount_total'], (float) $payload['shipping_total']);

            $order->forceFill([
                'contact_id' => $payload['contact_id'],
                'conversation_id' => $payload['conversation_id'],
                'assigned_to' => $payload['assigned_to'],
                'status' => $payload['status'],
                'shipping_total' => number_format((float) $payload['shipping_total'], 2, '.', ''),
                'discount_total' => $totals['discount_total'],
                'subtotal' => $totals['subtotal'],
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'notes' => $payload['notes'],
            ])->save();

            $order->items()->delete();

            foreach ($lines as $line) {
                $order->items()->create($line);
            }
        });
    }

    public function render()
    {
        $contacts = Contact::query()
            ->when($this->contactSearch !== '', function ($query) {
                $term = '%'.$this->contactSearch.'%';
                $query->where(fn ($q) => $q->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('whatsapp', 'like', $term));
            })
            ->orderBy('first_name')
            ->limit(100)
            ->get();

        return view('livewire.orders.form', [
            'contacts' => $contacts,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'totals' => $this->totals(),
            'statuses' => [OrderStatus::Draft, OrderStatus::Pending],
        ])->title($this->order ? __('crm.orders.edit') : __('crm.orders.new'));
    }
}
