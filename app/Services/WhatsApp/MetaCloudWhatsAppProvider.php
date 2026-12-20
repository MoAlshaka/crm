<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsApp\WhatsAppProviderContract;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaCloudWhatsAppProvider implements WhatsAppProviderContract
{
    public function sendTextMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $body,
    ): array {
        return $this->send($phoneNumberId, $accessToken, [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->to($toNormalizedPhone),
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $body],
        ]);
    }

    public function sendTemplateMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $templateName,
        string $languageCode = 'ar',
        array $components = [],
    ): array {
        $template = [
            'name' => $templateName,
            'language' => ['code' => $languageCode],
        ];

        if ($components !== []) {
            $template['components'] = $components;
        }

        return $this->send($phoneNumberId, $accessToken, [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->to($toNormalizedPhone),
            'type' => 'template',
            'template' => $template,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{provider_message_id: string|null, status: string, error?: string|null}
     */
    protected function send(string $phoneNumberId, string $accessToken, array $payload): array
    {
        $version = config('whatsapp.meta.graph_version', 'v21.0');
        $base = rtrim((string) config('whatsapp.meta.base_url', 'https://graph.facebook.com'), '/');
        $url = "{$base}/{$version}/{$phoneNumberId}/messages";

        try {
            $response = Http::withToken($accessToken)
                ->timeout((int) config('whatsapp.meta.timeout', 15))
                ->post($url, $payload)
                ->throw();

            $messageId = $response->json('messages.0.id');

            return [
                'provider_message_id' => is_string($messageId) ? $messageId : null,
                'status' => 'sent',
                'error' => null,
            ];
        } catch (RequestException $exception) {
            Log::warning('WhatsApp send failed', [
                'phone_number_id' => $phoneNumberId,
                'status' => $exception->response?->status(),
                'body' => $exception->response?->json(),
            ]);

            return [
                'provider_message_id' => null,
                'status' => 'failed',
                'error' => (string) ($exception->response?->json('error.message') ?? $exception->getMessage()),
            ];
        }
    }

    protected function to(string $normalizedPhone): string
    {
        return ltrim($normalizedPhone, '+');
    }
}
