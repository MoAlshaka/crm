<?php

namespace App\Actions\WhatsApp;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\WhatsApp\MessagingWindowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Queues an outbound WhatsApp message.
 *
 * Inside the 24h window a free-form text reply is allowed. Outside it the
 * caller must supply an approved template, which WhatsApp permits at any time.
 */
class SendWhatsAppMessageAction
{
    public function __construct(protected MessagingWindowService $window) {}

    /**
     * @param  array{template_name?: string|null, language?: string|null, components?: array<int, mixed>|null}  $options
     */
    public function execute(Conversation $conversation, ?User $actor, string $body, array $options = []): Message
    {
        $body = trim($body);
        $templateName = trim((string) ($options['template_name'] ?? ''));
        $isTemplate = $templateName !== '';

        if ($body === '' && ! $isTemplate) {
            throw ValidationException::withMessages([
                'body' => [__('crm.inbox.empty_message')],
            ]);
        }

        if (! $isTemplate && ! $this->window->canSendFreeformReply($conversation)) {
            throw ValidationException::withMessages([
                'body' => [__('crm.inbox.messaging_window_closed')],
            ]);
        }

        return DB::transaction(function () use ($conversation, $actor, $body, $isTemplate, $templateName, $options) {
            $message = Message::query()->create([
                'tenant_id' => $conversation->tenant_id,
                'conversation_id' => $conversation->id,
                'direction' => MessageDirection::Outbound,
                'type' => $isTemplate ? MessageType::Template : MessageType::Text,
                'body' => $body !== '' ? $body : $templateName,
                'payload' => $isTemplate ? [
                    'template_name' => $templateName,
                    'language' => $options['language'] ?? 'ar',
                    'components' => $options['components'] ?? [],
                ] : null,
                'status' => MessageStatus::Pending,
                'sender_id' => $actor?->id,
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            SendWhatsAppMessageJob::dispatch($message->id);

            return $message->load(['sender', 'conversation.contact']);
        });
    }
}
