<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/**
 * Validates the X-Hub-Signature-256 header Meta sends with every webhook.
 *
 * A missing app secret is a configuration error, not an invalid request:
 * it throws instead of quietly rejecting every webhook with a 403.
 */
class WhatsAppSignatureValidator
{
    public function isValid(?string $signatureHeader, string $payload): bool
    {
        $secret = $this->secret();

        if (! is_string($signatureHeader) || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader);
    }

    public function secret(): string
    {
        $secret = config('whatsapp.meta.app_secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException(
                'WHATSAPP_APP_SECRET is not configured. Set it in .env before receiving WhatsApp webhooks.'
            );
        }

        return $secret;
    }
}
