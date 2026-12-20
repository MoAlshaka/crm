<?php

namespace Tests\Feature;

use App\Actions\WhatsApp\ProcessIncomingWhatsAppMessageAction;
use App\Actions\WhatsApp\ProcessMessageStatusUpdateAction;
use App\Jobs\ProcessWhatsAppWebhookJob;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected Channel $channel;

    protected string $secret = 'test-app-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['whatsapp.meta.app_secret' => $this->secret]);

        $this->tenant = $this->makeTenant();
        $this->owner = $this->makeUser($this->tenant, 'owner', 'owner@wa.test');
        app(TenantContext::class)->set($this->tenant);

        $this->channel = Channel::create([
            'tenant_id' => $this->tenant->id,
            'provider' => 'meta_cloud',
            'phone_number_id' => '123456789',
            'display_phone' => '+201000000000',
            'verify_token' => 'verify-token-123',
            'status' => 'connected',
            'connected_at' => now(),
        ]);
    }

    protected function payload(string $messageId = 'wamid.test1', string $from = '201012345678', string $body = 'Hello from WhatsApp'): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'contacts' => [[
                            'profile' => ['name' => 'Webhook Customer'],
                            'wa_id' => $from,
                        ]],
                        'messages' => [[
                            'from' => $from,
                            'id' => $messageId,
                            'timestamp' => (string) now()->timestamp,
                            'type' => 'text',
                            'text' => ['body' => $body],
                        ]],
                    ],
                ]],
            ]],
        ];
    }

    protected function signedPost(array $payload, ?string $secret = null)
    {
        $body = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', $body, $secret ?? $this->secret);

        return $this->call(
            'POST',
            '/api/v1/webhooks/whatsapp/'.$this->channel->id,
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature],
            $body
        );
    }

    public function test_webhook_verification_succeeds_with_valid_token(): void
    {
        $this->get('/api/v1/webhooks/whatsapp/'.$this->channel->id.'?'.http_build_query([
            'hub.mode' => 'subscribe',
            'hub.verify_token' => 'verify-token-123',
            'hub.challenge' => 'challenge-token',
        ]))
            ->assertOk()
            ->assertSee('challenge-token');
    }

    public function test_webhook_verification_fails_with_invalid_token(): void
    {
        $this->get('/api/v1/webhooks/whatsapp/'.$this->channel->id.'?'.http_build_query([
            'hub.mode' => 'subscribe',
            'hub.verify_token' => 'wrong-token',
            'hub.challenge' => 'challenge-token',
        ]))->assertForbidden();
    }

    public function test_incoming_webhook_creates_contact_conversation_and_message(): void
    {
        $this->signedPost($this->payload())->assertOk();

        $contact = Contact::query()->where('whatsapp', '+201012345678')->first();

        $this->assertNotNull($contact, 'The contact was not created from the webhook.');
        $this->assertSame('Webhook Customer', $contact->first_name);
        $this->assertSame('whatsapp', $contact->source);

        $conversation = Conversation::query()->where('contact_id', $contact->id)->first();
        $this->assertNotNull($conversation);
        $this->assertSame($this->channel->id, $conversation->channel_id);
        $this->assertSame(1, $conversation->unread_count);

        $this->assertDatabaseHas('messages', [
            'tenant_id' => $this->tenant->id,
            'conversation_id' => $conversation->id,
            'provider_message_id' => 'wamid.test1',
            'body' => 'Hello from WhatsApp',
            'direction' => 'inbound',
        ]);
    }

    public function test_duplicate_webhook_does_not_create_duplicate_message(): void
    {
        $payload = $this->payload('wamid.duplicate');

        $this->signedPost($payload)->assertOk();
        $this->signedPost($payload)->assertOk();

        $this->assertSame(1, Message::query()->where('provider_message_id', 'wamid.duplicate')->count());
        $this->assertSame(1, WebhookEvent::query()->where('provider_event_id', 'wamid.duplicate')->count());
    }

    public function test_webhook_rejects_an_invalid_signature(): void
    {
        $this->signedPost($this->payload('wamid.badsig'), 'a-different-secret')->assertForbidden();

        $this->assertSame(0, Message::query()->where('provider_message_id', 'wamid.badsig')->count());
        $this->assertSame(0, WebhookEvent::query()->count());
    }

    public function test_webhook_fails_loudly_when_the_app_secret_is_missing(): void
    {
        config(['whatsapp.meta.app_secret' => null]);

        $this->signedPost($this->payload('wamid.nosecret'))->assertStatus(500);

        $this->assertSame(0, Message::query()->count());
    }

    public function test_auto_create_contact_off_skips_unknown_numbers(): void
    {
        $this->tenant->forceFill(['settings' => ['whatsapp' => ['auto_create_contact' => false]]])->save();

        $this->signedPost($this->payload('wamid.unknown', '201099988877'))->assertOk();

        $this->assertSame(0, Contact::query()->count());
        $this->assertSame(0, Message::query()->count());
        $this->assertSame(1, WebhookEvent::query()->count());
    }

    public function test_auto_create_lead_creates_a_lead_for_new_whatsapp_contacts(): void
    {
        $this->tenant->forceFill(['settings' => [
            'whatsapp' => ['auto_create_contact' => true, 'auto_create_lead' => true],
        ]])->save();

        $this->signedPost($this->payload('wamid.lead', '201055566677'))->assertOk();

        $this->assertSame(1, Lead::query()->where('phone', '+201055566677')->count());
    }

    public function test_country_code_comes_from_the_tenant_settings(): void
    {
        $this->tenant->forceFill(['settings' => [
            'whatsapp' => ['country_code' => 'SA'],
        ]])->save();

        // Saudi mobile written without the country code.
        $this->signedPost($this->payload('wamid.sa', '0551234567'))->assertOk();

        $this->assertNotNull(Contact::query()->where('whatsapp', '+966551234567')->first());
    }

    public function test_the_queue_job_sets_the_tenant_without_an_authenticated_user(): void
    {
        $payload = $this->payload('wamid.job');

        $event = WebhookEvent::create([
            'channel_id' => $this->channel->id,
            'tenant_id' => $this->tenant->id,
            'provider_event_id' => 'wamid.job',
            'event_type' => 'messages',
            'payload' => $payload,
            'status' => 'received',
        ]);

        // Simulate a queue worker: no logged-in user and no tenant in context.
        Auth::logout();
        app(TenantContext::class)->forget();

        (new ProcessWhatsAppWebhookJob($event->id))->handle(
            app(ProcessIncomingWhatsAppMessageAction::class),
            app(ProcessMessageStatusUpdateAction::class),
            app(TenantContext::class),
        );

        $this->assertSame(1, Message::query()->withoutGlobalScope('tenant')->where('provider_message_id', 'wamid.job')->count());
        $this->assertSame('processed', $event->fresh()->status->value);
    }
}
