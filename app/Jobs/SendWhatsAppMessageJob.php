<?php

namespace App\Jobs;

use App\Contracts\WhatsApp\WhatsAppProviderContract;
use App\Enums\MessageStatus;
use App\Models\Message;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public function __construct(public int $messageId) {}

    public function handle(WhatsAppProviderContract $provider, TenantContext $context): void
    {
        $message = Message::query()->withoutGlobalScope('tenant')->find($this->messageId);

        if (! $message || $message->status !== MessageStatus::Pending) {
            return;
        }

        $conversation = $message->conversation()->withoutGlobalScope('tenant')->with(['contact', 'channel.credentials'])->first();

        if (! $conversation) {
            $this->fail($message, 'conversation_missing');

            return;
        }

        $tenant = Tenant::query()->find($conversation->tenant_id);

        if (! $tenant) {
            $this->fail($message, 'tenant_missing');

            return;
        }

        $previous = $context->tenant();
        $context->set($tenant);

        try {
            $channel = $conversation->channel;
            $token = $channel?->credentials?->getAccessToken();
            $phoneNumberId = $channel?->phone_number_id;
            $toPhone = $conversation->contact?->whatsapp ?: $conversation->contact?->phone;

            if (! $token || ! $phoneNumberId || ! $toPhone) {
                $this->fail($message, 'channel_not_configured');

                return;
            }

            $result = $message->isTemplate()
                ? $provider->sendTemplateMessage(
                    $phoneNumberId,
                    $token,
                    $toPhone,
                    (string) ($message->payload['template_name'] ?? ''),
                    (string) ($message->payload['language'] ?? 'ar'),
                    (array) ($message->payload['components'] ?? []),
                )
                : $provider->sendTextMessage($phoneNumberId, $token, $toPhone, (string) $message->body);

            if (($result['status'] ?? 'failed') === 'failed') {
                $message->forceFill([
                    'status' => MessageStatus::Failed,
                    'failed_at' => now(),
                    'error_code' => 'provider_failed',
                ])->save();

                return;
            }

            $message->forceFill([
                'provider_message_id' => $result['provider_message_id'] ?? null,
                'status' => MessageStatus::Sent,
                'sent_at' => now(),
            ])->save();
        } finally {
            $context->set($previous);
        }
    }

    protected function fail(Message $message, string $reason): void
    {
        $message->forceFill([
            'status' => MessageStatus::Failed,
            'failed_at' => now(),
            'error_code' => $reason,
        ])->save();
    }
}
