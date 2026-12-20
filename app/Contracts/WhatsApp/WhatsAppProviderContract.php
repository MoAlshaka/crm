<?php

namespace App\Contracts\WhatsApp;

interface WhatsAppProviderContract
{
    /**
     * @return array{provider_message_id: string|null, status: string, error?: string|null}
     */
    public function sendTextMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $body,
    ): array;

    /**
     * Send an approved template message (allowed outside the 24h window).
     *
     * @param  array<int, array<string, mixed>>  $components
     * @return array{provider_message_id: string|null, status: string, error?: string|null}
     */
    public function sendTemplateMessage(
        string $phoneNumberId,
        string $accessToken,
        string $toNormalizedPhone,
        string $templateName,
        string $languageCode = 'ar',
        array $components = [],
    ): array;
}
