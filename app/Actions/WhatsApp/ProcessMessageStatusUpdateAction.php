<?php

namespace App\Actions\WhatsApp;

use App\Enums\MessageStatus;
use App\Models\Channel;
use App\Models\Message;

class ProcessMessageStatusUpdateAction
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(Channel $channel, array $payload): ?Message
    {
        $providerMessageId = (string) ($payload['id'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        if ($providerMessageId === '' || $status === '') {
            return null;
        }

        $message = Message::query()
            ->where('tenant_id', $channel->tenant_id)
            ->where('provider_message_id', $providerMessageId)
            ->first();

        if (! $message) {
            return null;
        }

        $timestamp = isset($payload['timestamp'])
            ? now()->createFromTimestamp((int) $payload['timestamp'])
            : now();

        $updates = match ($status) {
            'sent' => ['status' => MessageStatus::Sent, 'sent_at' => $timestamp],
            'delivered' => ['status' => MessageStatus::Delivered, 'delivered_at' => $timestamp],
            'read' => ['status' => MessageStatus::Read, 'read_at' => $timestamp],
            'failed' => [
                'status' => MessageStatus::Failed,
                'failed_at' => $timestamp,
                'error_code' => (string) ($payload['errors'][0]['code'] ?? 'provider_failed'),
            ],
            default => [],
        };

        if ($updates === []) {
            return $message;
        }

        $message->forceFill($updates)->save();

        return $message;
    }
}
