<?php

namespace Tests\Feature;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Livewire\Orders\Form as OrderForm;
use App\Livewire\Orders\Index as OrdersIndex;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected Contact $contact;

    protected Product $laptop;

    protected Product $printer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant();
        $this->owner = $this->makeUser($this->tenant, 'owner', 'owner@orders.test');
        app(TenantContext::class)->set($this->tenant);

        $this->contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'first_name' => 'محمود',
            'last_name' => 'عبد العال',
            'phone' => '01001234567',
            'whatsapp' => '+201001234567',
        ]);

        $this->laptop = Product::create([
            'tenant_id' => $this->tenant->id,
            'sku' => 'P-1',
            'name' => 'جهاز نقاط بيع',
            'price' => 12500,
            'cost' => 9000,
            'tax_rate' => 0,
            'track_stock' => true,
            'stock_quantity' => 10,
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        $this->printer = Product::create([
            'tenant_id' => $this->tenant->id,
            'sku' => 'P-2',
            'name' => 'طابعة فواتير',
            'price' => 3200,
            'cost' => 2100,
            'tax_rate' => 0,
            'track_stock' => true,
            'stock_quantity' => 4,
            'reorder_level' => 1,
            'is_active' => true,
        ]);
    }

    public function test_an_order_can_carry_multiple_line_items(): void
    {
        $order = app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'status' => 'pending',
            'shipping_total' => 150,
            'discount_total' => 0,
            'items' => [
                ['product_id' => $this->laptop->id, 'quantity' => 2],
                ['product_id' => $this->printer->id, 'quantity' => 3],
                ['product_name' => 'خدمة التركيب', 'quantity' => 1, 'unit_price' => 500],
            ],
        ], $this->owner);

        $this->assertSame(3, $order->items()->count());
        // 2*12500 + 3*3200 + 1*500 = 35100, plus 150 shipping
        $this->assertSame('35250.00', (string) $order->grand_total);
        $this->assertSame('35100.00', (string) $order->subtotal);
        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_an_order_keeps_the_conversation_that_produced_it(): void
    {
        $channel = Channel::create([
            'tenant_id' => $this->tenant->id,
            'phone_number_id' => '123',
            'verify_token' => 'vt-order',
            'status' => 'connected',
        ]);

        $conversation = Conversation::create([
            'tenant_id' => $this->tenant->id,
            'channel_id' => $channel->id,
            'contact_id' => $this->contact->id,
            'status' => 'open',
            'last_inbound_at' => now(),
        ]);

        $message = Message::create([
            'tenant_id' => $this->tenant->id,
            'conversation_id' => $conversation->id,
            'provider_message_id' => 'wamid.order',
            'direction' => 'inbound',
            'type' => 'text',
            'body' => 'عايز 2 جهاز',
            'status' => 'delivered',
        ]);

        $order = app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'source' => 'whatsapp',
            'items' => [['product_id' => $this->laptop->id, 'quantity' => 2]],
        ], $this->owner);

        $this->assertSame($conversation->id, $order->conversation_id);
        $this->assertSame($message->id, $order->message_id);
        $this->assertSame('whatsapp', $order->source);
    }

    public function test_confirming_an_order_reserves_stock(): void
    {
        $order = $this->draftOrder(quantity: 3);

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::Confirmed, $this->owner);

        $this->assertSame(7, $this->laptop->fresh()->stock_quantity);
        $this->assertTrue($order->fresh()->stock_reserved);
        $this->assertSame('confirmed', $order->fresh()->status->value);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'old_status' => 'pending',
            'new_status' => 'confirmed',
        ]);
    }

    public function test_cancelling_a_confirmed_order_returns_the_stock(): void
    {
        $order = $this->draftOrder(quantity: 3);
        $transitions = app(ChangeOrderStatusAction::class);

        $transitions->execute($order, OrderStatus::Confirmed, $this->owner);
        $this->assertSame(7, $this->laptop->fresh()->stock_quantity);

        app(CancelOrderAction::class)->execute($order->fresh(), $this->owner, 'العميل غيّر رأيه');

        $this->assertSame(10, $this->laptop->fresh()->stock_quantity);
        $this->assertFalse($order->fresh()->stock_reserved);
        $this->assertSame('cancelled', $order->fresh()->status->value);
    }

    public function test_confirming_beyond_available_stock_is_rejected(): void
    {
        $order = $this->draftOrder(quantity: 50);

        $this->expectException(ValidationException::class);

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::Confirmed, $this->owner);
    }

    public function test_negative_stock_is_allowed_when_the_tenant_setting_is_on(): void
    {
        $this->tenant->forceFill(['settings' => ['inventory' => ['allow_negative_stock' => true]]])->save();

        $order = $this->draftOrder(quantity: 12);

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::Confirmed, $this->owner);

        $this->assertSame(-2, $this->laptop->fresh()->stock_quantity);
    }

    public function test_an_invalid_status_transition_is_rejected(): void
    {
        $order = $this->draftOrder(quantity: 1);

        $this->expectException(ValidationException::class);

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::Delivered, $this->owner);
    }

    public function test_the_orders_screen_renders(): void
    {
        $this->draftOrder(quantity: 1);

        $this->actingAsTenant($this->owner)
            ->get('/ar/orders')
            ->assertOk()
            ->assertSee(__('crm.orders.title', [], 'ar'), false);

        Livewire::actingAs($this->owner)->test(OrdersIndex::class)->assertOk();
    }

    public function test_the_order_form_creates_an_order_with_two_items(): void
    {
        Livewire::actingAs($this->owner)
            ->test(OrderForm::class)
            ->set('contactId', (string) $this->contact->id)
            ->set('status', 'pending')
            ->set('items.0.product_id', (string) $this->laptop->id)
            ->set('items.1', [
                'product_id' => (string) $this->printer->id,
                'product_name' => $this->printer->name,
                'quantity' => '2',
                'unit_price' => '3200',
                'discount' => '0',
                'tax' => '0',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(2, $order->items()->count());
        $this->assertSame('pending', $order->status->value);
        $this->assertSame('18900.00', (string) $order->grand_total);
    }

    protected function draftOrder(int $quantity, string $status = 'pending'): Order
    {
        return app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'status' => $status,
            'items' => [['product_id' => $this->laptop->id, 'quantity' => $quantity]],
        ], $this->owner);
    }
}
