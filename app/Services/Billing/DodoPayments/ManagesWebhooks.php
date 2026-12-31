<?php

namespace App\Services\Billing\DodoPayments;

use RuntimeException;

trait ManagesWebhooks
{
    public function listWebhooks(int $limit = 100): array
    {
        $response = $this->http()->get('/webhooks', [
            'limit' => min(100, max(1, $limit)),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to list Dodo webhooks: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array{data?: list<array<string, mixed>>, items?: list<array<string, mixed>>} $body */
        $body = $response->json() ?? [];
        $items = $body['data'] ?? $body['items'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    public function createWebhook(array $payload): array
    {
        $response = $this->http()->post('/webhooks', $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to create Dodo webhook: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function updateWebhook(string $webhookId, array $payload): array
    {
        $response = $this->http()->patch('/webhooks/'.$webhookId, $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to update Dodo webhook: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function retrieveWebhookSecret(string $webhookId): ?string
    {
        $response = $this->http()->get('/webhooks/'.$webhookId.'/secret');

        if (! $response->successful()) {
            return null;
        }

        /** @var array{secret?: string, key?: string, webhook_secret?: string} $data */
        $data = $response->json() ?? [];
        $secret = $data['secret'] ?? $data['key'] ?? $data['webhook_secret'] ?? null;

        return is_string($secret) && $secret !== '' ? $secret : null;
    }
}
