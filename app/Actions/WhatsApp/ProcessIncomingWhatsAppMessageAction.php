<?php

namespace App\Actions\WhatsApp;

use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Pipeline;
use App\Models\Tenant;
use App\Services\PhoneNormalizationService;
use App\Services\TenantSettings;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Turns one inbound WhatsApp message into a contact, a conversation and a
 * message row. Idempotent on the provider message id, so Meta redeliveries
 * never duplicate anything.
 */
class ProcessIncomingWhatsAppMessageAction
{
    public function __construct(
        protected PhoneNormalizationService $phones,
        protected TenantContext $context,
        protected TenantSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(Channel $channel, array $payload, ?string $contactName = null): ?Message
    {
        $this->ensureTenant($channel);

        $providerMessageId = (string) ($payload['id'] ?? '');
        $fromPhone = (string) ($payload['from'] ?? '');
        // Meta sends wa_id without '+', so normalization must decide the
        // country code itself (tenant setting), not assume a leading '+'.
        $normalizedPhone = $this->phones->normalize($fromPhone, $this->settings->countryCode());

        if ($normalizedPhone === '') {
            $normalizedPhone = '+'.$fromPhone;
        }

        if ($providerMessageId !== '') {
            $existing = Message::query()
                ->where('tenant_id', $channel->tenant_id)
                ->where('provider_message_id', $providerMessageId)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($channel, $payload, $contactName, $providerMessageId, $fromPhone, $normalizedPhone) {
            $contact = $this->findContact($channel, $normalizedPhone, $fromPhone, $contactName);

            if (! $contact) {
                // auto_create_contact is off and the number is unknown: the
                // webhook event is stored, but no contact is invented.
                return null;
            }

            $conversation = Conversation::query()->firstOrCreate(
                ['channel_id' => $channel->id, 'contact_id' => $contact->id],
                [
                    'tenant_id' => $channel->tenant_id,
                    'status' => ConversationStatus::Open,
                    'unread_count' => 0,
                ]
            );

            $body = $this->extractBody($payload);
            $type = MessageType::tryFrom((string) ($payload['type'] ?? 'text')) ?? MessageType::Text;
            $sentAt = isset($payload['timestamp'])
                ? now()->createFromTimestamp((int) $payload['timestamp'])
                : now();

            $message = Message::query()->create([
                'tenant_id' => $channel->tenant_id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => $providerMessageId ?: null,
                'direction' => MessageDirection::Inbound,
                'type' => $type,
                'body' => $body,
                'payload' => $payload,
                'status' => MessageStatus::Delivered,
                'sent_at' => $sentAt,
                'delivered_at' => $sentAt,
            ]);

            $conversation->forceFill([
                'last_message_at' => $sentAt,
                'last_inbound_at' => $sentAt,
                'unread_count' => (int) $conversation->unread_count + 1,
                'status' => $conversation->status === ConversationStatus::Closed
                    ? ConversationStatus::Open
                    : $conversation->status,
            ])->save();

            return $message;
        });
    }

    protected function findContact(Channel $channel, string $normalizedPhone, string $rawPhone, ?string $contactName): ?Contact
    {
        $contact = Contact::query()
            ->where('tenant_id', $channel->tenant_id)
            ->where(function ($query) use ($normalizedPhone, $rawPhone) {
                $query->where('whatsapp', $normalizedPhone)
                    ->orWhere('mobile', $normalizedPhone)
                    ->orWhere('phone', $normalizedPhone)
                    ->orWhere('whatsapp', $rawPhone)
                    ->orWhere('mobile', $rawPhone)
                    ->orWhere('phone', $rawPhone);
            })
            ->first();

        if ($contact) {
            if (empty($contact->whatsapp)) {
                $contact->forceFill(['whatsapp' => $normalizedPhone])->save();
            }

            return $contact;
        }

        if (! $this->settings->autoCreateContact()) {
            return null;
        }

        $name = trim((string) $contactName);
        $contact = Contact::query()->create([
            'tenant_id' => $channel->tenant_id,
            'first_name' => $name !== '' ? $name : $normalizedPhone,
            'phone' => $normalizedPhone,
            'mobile' => $normalizedPhone,
            'whatsapp' => $normalizedPhone,
            'source' => 'whatsapp',
            'status' => 'active',
        ]);

        if ($this->settings->autoCreateLead()) {
            $this->createLead($channel, $contact);
        }

        return $contact;
    }

    protected function createLead(Channel $channel, Contact $contact): void
    {
        $pipeline = Pipeline::query()->where('type', 'lead')->where('is_default', true)->first();
        $stage = $pipeline?->stages()->orderBy('sort_order')->first();

        Lead::query()->create([
            'tenant_id' => $channel->tenant_id,
            'name' => $contact->fullName() ?: (string) $contact->phone,
            'email' => $contact->email,
            'phone' => $contact->phone,
            'source' => 'whatsapp',
            'status' => 'new',
            'score' => 10,
            'value' => 0,
            'pipeline_id' => $pipeline?->id,
            'stage_id' => $stage?->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function extractBody(array $payload): string
    {
        $type = (string) ($payload['type'] ?? 'text');

        return match ($type) {
            'text' => (string) ($payload['text']['body'] ?? ''),
            'image' => (string) ($payload['image']['caption'] ?? '[image]'),
            'video' => (string) ($payload['video']['caption'] ?? '[video]'),
            'audio' => '[audio]',
            'document' => (string) ($payload['document']['filename'] ?? '[document]'),
            'location' => '[location]',
            'button' => (string) ($payload['button']['text'] ?? '[button]'),
            'interactive' => (string) ($payload['interactive']['button_reply']['title'] ?? '[interactive]'),
            default => '['.$type.']',
        };
    }

    public function ensureTenant(Channel $channel): void
    {
        if ($this->context->id() === $channel->tenant_id) {
            return;
        }

        $tenant = Tenant::query()->find($channel->tenant_id);

        if ($tenant) {
            $this->context->set($tenant);
        }
    }
}
