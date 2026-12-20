<?php

namespace Tests\Feature;

use App\Actions\Orders\CreateOrderAction;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected Tenant $tenant;

    protected Tenant $otherTenant;

    protected User $user;

    protected Contact $contact;

    protected Product $product;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant('شركة أ', 'company-a');
        $this->user = $this->makeUser($this->tenant, 'owner', 'api-a@test.test');
        app(TenantContext::class)->set($this->tenant);

        $this->contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'first_name' => 'عميل',
            'phone' => '01000000001',
            'whatsapp' => '+201000000001',
        ]);

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'sku' => 'API-1',
            'name' => 'منتج',
            'price' => 100,
            'tax_rate' => 0,
            'track_stock' => true,
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $this->otherTenant = $this->makeTenant('شركة ب', 'company-b');
        app(TenantContext::class)->set($this->otherTenant);
        $otherUser = $this->makeUser($this->otherTenant, 'owner', 'api-b@test.test');

        $otherContact = Contact::create([
            'tenant_id' => $this->otherTenant->id,
            'first_name' => 'عميل ب',
            'phone' => '01000000002',
        ]);

        $otherOrder = app(CreateOrderAction::class)->execute([
            'contact_id' => $otherContact->id,
            'status' => 'pending',
            'items' => [['product_name' => 'بند حر', 'quantity' => 1, 'unit_price' => 50]],
        ], $otherUser);

        $this->otherOrderId = $otherOrder->id;
        $this->otherContactId = $otherContact->id;

        app(TenantContext::class)->set($this->tenant);
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    protected int $otherOrderId;

    protected int $otherContactId;

    protected function api()
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->token);
    }

    public function test_the_api_requires_a_token(): void
    {
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    }

    public function test_the_api_lists_only_the_tokens_own_orders(): void
    {
        app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'status' => 'pending',
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ], $this->user);

        $response = $this->api()->getJson('/api/v1/orders')->assertOk();

        $response->assertJsonCount(1, 'data');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_the_api_creates_an_order_with_multiple_items(): void
    {
        $response = $this->api()->postJson('/api/v1/orders', [
            'contact_id' => $this->contact->id,
            'status' => 'pending',
            'notes' => 'من أداة خارجية',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 3],
                ['product_name' => 'شحن', 'quantity' => 1, 'unit_price' => 25],
            ],
        ])->assertCreated();

        $response->assertJsonPath('data.items.0.quantity', 3);
        $this->assertSame(2, Order::query()->first()->items()->count());
        $this->assertSame('api', Order::query()->first()->source);
    }

    public function test_the_api_rejects_a_contact_from_another_tenant(): void
    {
        $this->api()->postJson('/api/v1/orders', [
            'contact_id' => $this->otherContactId,
            'items' => [['product_name' => 'بند', 'quantity' => 1, 'unit_price' => 10]],
        ])->assertStatus(422);
    }

    public function test_the_api_cannot_open_another_tenants_order(): void
    {
        $this->api()->getJson('/api/v1/orders/'.$this->otherOrderId)->assertNotFound();
    }

    public function test_the_api_confirms_an_order_and_reserves_stock(): void
    {
        $order = app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'status' => 'pending',
            'items' => [['product_id' => $this->product->id, 'quantity' => 5]],
        ], $this->user);

        $this->api()->postJson('/api/v1/orders/'.$order->id.'/status', ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertSame(15, $this->product->fresh()->stock_quantity);
    }

    public function test_the_api_cancels_an_order_and_returns_stock(): void
    {
        $order = app(CreateOrderAction::class)->execute([
            'contact_id' => $this->contact->id,
            'status' => 'pending',
            'items' => [['product_id' => $this->product->id, 'quantity' => 4]],
        ], $this->user);

        $this->api()->postJson('/api/v1/orders/'.$order->id.'/status', ['status' => 'confirmed'])->assertOk();
        $this->assertSame(16, $this->product->fresh()->stock_quantity);

        $this->api()->postJson('/api/v1/orders/'.$order->id.'/cancel', ['reason' => 'طلب العميل'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(20, $this->product->fresh()->stock_quantity);
    }

    public function test_the_api_adjusts_product_stock(): void
    {
        $this->api()->postJson('/api/v1/products/'.$this->product->id.'/stock', ['delta' => 5])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 25);

        $this->api()->postJson('/api/v1/products/'.$this->product->id.'/stock', ['quantity' => 30])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 30);
    }
}
