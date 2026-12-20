<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\WebhookEventStatus;
use App\Jobs\ProcessWhatsAppWebhookJob;
use App\Models\Channel;
use App\Models\WebhookEvent;
use App\Services\WhatsApp\WhatsAppSignatureValidator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Public Meta Cloud API webhook. No authenticated user: the tenant comes from
 * the channel the webhook URL belongs to.
 */
class WhatsAppWebhookController
{
    public function verify(Request $request, int $channel): Response
    {
        $model = Channel::query()->withoutGlobalScope('tenant')->findOrFail($channel);

        $mode = (string) $request->query('hub_mode', $request->query('hub.mode'));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge'));

        if ($mode === 'subscribe' && hash_equals((string) $model->verify_token, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        abort(403);
    }

    public function handle(Request $request, int $channel, WhatsAppSignatureValidator $validator): Response
    {
        $model = Channel::query()->withoutGlobalScope('tenant')->findOrFail($channel);
        $payload = $request->getContent();

        try {
            $valid = $validator->isValid($request->header('X-Hub-Signature-256'), $payload);
        } catch (RuntimeException $exception) {
            // Loud configuration failure instead of silently rejecting everything.
            Log::critical('WhatsApp webhook cannot be verified: '.$exception->getMessage());

            abort(500, 'WhatsApp is not configured on this server.');
        }

        if (! $valid) {
            Log::warning('Invalid WhatsApp webhook signature', ['channel_id' => $model->id]);

            abort(403);
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($payload, true) ?: [];
        $providerEventId = $this->providerEventId($decoded);

        if ($providerEventId !== null) {
            $exists = WebhookEvent::query()
                ->withoutGlobalScope('tenant')
                ->where('channel_id', $model->id)
                ->where('provider_event_id', $providerEventId)
                ->exists();

            if ($exists) {
                return response('OK', 200);
            }
        }

        $event = WebhookEvent::query()->withoutGlobalScope('tenant')->create([
            'channel_id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'provider_event_id' => $providerEventId,
            'event_type' => $this->eventType($decoded),
            'payload' => $decoded,
            'status' => WebhookEventStatus::Received,
        ]);

        ProcessWhatsAppWebhookJob::dispatch($event->id);

        return response('OK', 200);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function providerEventId(array $payload): ?string
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                if (isset($value['messages'][0]['id'])) {
                    return (string) $value['messages'][0]['id'];
                }

                if (isset($value['statuses'][0]['id'])) {
                    return (string) $value['statuses'][0]['id'].'-'.($value['statuses'][0]['status'] ?? 'status');
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function eventType(array $payload): string
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (isset($change['value']['messages'])) {
                    return 'messages';
                }

                if (isset($change['value']['statuses'])) {
                    return 'statuses';
                }

                return (string) ($change['field'] ?? 'unknown');
            }
        }

        return 'unknown';
    }
}
