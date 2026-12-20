<?php

namespace Tests\Feature;

use App\Enums\MessageDirection;
use App\Enums\MessageType;
use App\Livewire\Inbox\Index as Inbox;
use App\Models\Channel;
use App\Models\ChannelCredential;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected Contact $contact;

    protected Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->makeTenant();
        $this->owner = $this->makeUser($this->tenant, 'owner', 'inbox@test.test');
        app(TenantContext::class)->set($this->tenant);

        $channel = Channel::create([
            'tenant_id' => $this->tenant->id,
            'phone_number_id' => '987654321',
            'display_phone' => '+201000000000',
            'verify_token' => 'inbox-verify',
            'status' => 'connected',
        ]);

        $credential = new ChannelCredential(['channel_id' => $channel->id]);
        $credential->storeAccessToken('fake-token');
        $credential->save();

        $this->contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'first_name' => 'سارة',
            'phone' => '01005556666',
            'whatsapp' => '+201005556666',
        ]);

        $this->conversation = Conversation::create([
            'tenant_id' => $this->tenant->id,
            'channel_id' => $channel->id,
            'contact_id' => $this->contact->id,
            'status' => 'open',
            'last_message_at' => now()->subMinutes(5),
            'last_inbound_at' => now()->subMinutes(5),
            'unread_count' => 2,
        ]);

        Message::create([
            'tenant_id' => $this->tenant->id,
            'conversation_id' => $this->conversation->id,
            'provider_message_id' => 'wamid.in',
            'direction' => 'inbound',
            'type' => 'text',
            'body' => 'ممكن أعرف السعر؟',
            'status' => 'delivered',
        ]);
    }

    public function test_the_inbox_renders_for_a_permitted_user(): void
    {
        $this->actingAsTenant($this->owner)->get('/ar/inbox')->assertOk();

        Livewire::actingAs($this->owner)
            ->test(Inbox::class)
            ->call('selectConversation', $this->conversation->id)
            ->assertSee('ممكن أعرف السعر؟');
    }

    public function test_selecting_a_conversation_clears_the_unread_counter(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Inbox::class)
            ->call('selectConversation', $this->conversation->id);

        $this->assertSame(0, $this->conversation->fresh()->unread_count);
    }

    public function test_a_reply_inside_the_window_is_sent_through_the_provider(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out']]], 200),
        ]);

        Livewire::actingAs($this->owner)
            ->test(Inbox::class)
            ->call('selectConversation', $this->conversation->id)
            ->set('reply', 'السعر 12 ألف جنيه')
            ->call('sendReply')
            ->assertHasNoErrors();

        $message = Message::query()->where('direction', 'outbound')->latest('id')->first();

        $this->assertNotNull($message);
        $this->assertSame(MessageDirection::Outbound, $message->direction);
        $this->assertSame(MessageType::Text, $message->type);
        $this->assertSame('wamid.out', $message->provider_message_id);
        $this->assertSame($this->owner->id, $message->sender_id);

        Http::assertSent(fn ($request) => str_contains($request->url(), '987654321/messages')
            && $request['text']['body'] === 'السعر 12 ألف جنيه');
    }

    public function test_a_reply_outside_the_window_is_rejected(): void
    {
        $this->conversation->forceFill(['last_inbound_at' => now()->subHours(30)])->save();

        Livewire::actingAs($this->owner)
            ->test(Inbox::class)
            ->call('selectConversation', $this->conversation->id)
            ->set('reply', 'متأخر')
            ->call('sendReply')
            ->assertHasErrors('reply');

        $this->assertSame(0, Message::query()->where('direction', 'outbound')->count());
    }

    public function test_a_template_can_be_sent_outside_the_window(): void
    {
        $this->conversation->forceFill(['last_inbound_at' => now()->subHours(30)])->save();

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.tpl']]], 200),
        ]);

        Livewire::actingAs($this->owner)
            ->test(Inbox::class)
            ->call('selectConversation', $this->conversation->id)
            ->set('templateName', 'order_update')
            ->set('templateLanguage', 'ar')
            ->call('sendTemplate')
            ->assertHasNoErrors();

        $message = Message::query()->where('type', 'template')->latest('id')->first();

        $this->assertNotNull($message);
        $this->assertSame('order_update', $message->payload['template_name']);
        $this->assertSame('wamid.tpl', $message->provider_message_id);

        Http::assertSent(fn ($request) => $request['type'] === 'template'
            && $request['template']['name'] === 'order_update');
    }

    public function test_the_inbox_is_closed_to_roles_without_the_permission(): void
    {
        $accountant = $this->makeUser($this->tenant, 'accountant', 'acc-inbox@test.test');

        $this->actingAsTenant($accountant)->get('/ar/inbox')->assertForbidden();
    }
}
