<?php

namespace App\Jobs;

use App\Actions\WhatsApp\ProcessIncomingWhatsAppMessageAction;
use App\Actions\WhatsApp\ProcessMessageStatusUpdateAction;
use App\Enums\WebhookEventStatus;
use App\Models\Channel;
use App\Models\Tenant;
use App\Models\WebhookEvent;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * A queue worker has no authenticated user, and the tenant scope fails closed
 * (whereRaw('1 = 0')), so the tenant must be set explicitly before any query.
 */
class ProcessWhatsAppWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public int $webhookEventId) {}

    public function handle(
        ProcessIncomingWhatsAppMessageAction $incoming,
        ProcessMessageStatusUpdateAction $statusUpdate,
        TenantContext $context,
    ): void {
        $event = WebhookEvent::query()->withoutGlobalScope('tenant')->find($this->webhookEventId);

        if (! $event) {
            return;
        }

        $channel = Channel::query()->withoutGlobalScope('tenant')->find($event->channel_id);

        if (! $channel) {
            $event->forceFill([
                'status' => WebhookEventStatus::Failed,
                'error_message' => 'Channel not found',
                'processed_at' => now(),
            ])->save();

            return;
        }

        $tenant = Tenant::query()->find($channel->tenant_id);

        if (! $tenant) {
            $event->forceFill([
                'status' => WebhookEventStatus::Failed,
                'error_message' => 'Tenant not found',
                'processed_at' => now(),
            ])->save();

            return;
        }

        // Remember the previous context so a synchronous queue run inside an
        // HTTP request does not strip the tenant from the rest of that request.
        $previous = $context->tenant();
        $context->set($tenant);

        try {
            $payload = $event->payload;

            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $contactName = $value['contacts'][0]['profile']['name'] ?? null;

                    foreach ($value['messages'] ?? [] as $message) {
                        $incoming->execute($channel, $message, is_string($contactName) ? $contactName : null);
                    }

                    foreach ($value['statuses'] ?? [] as $status) {
                        $statusUpdate->execute($channel, $status);
                    }
                }
            }

            $event->forceFill([
                'status' => WebhookEventStatus::Processed,
                'processed_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            Log::error('WhatsApp webhook processing failed', [
                'webhook_event_id' => $event->id,
                'message' => $exception->getMessage(),
            ]);

            $event->forceFill([
                'status' => WebhookEventStatus::Failed,
                'error_message' => $exception->getMessage(),
                'processed_at' => now(),
            ])->save();

            throw $exception;
        } finally {
            $context->set($previous);
        }
    }
}
