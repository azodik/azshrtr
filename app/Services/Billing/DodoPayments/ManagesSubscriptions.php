<?php

namespace App\Services\Billing\DodoPayments;

use Illuminate\Support\Facades\Log;
use RuntimeException;

trait ManagesSubscriptions
{
    public function previewChangePlan(
        string $subscriptionId,
        string $productId,
        string $prorationBillingMode = 'difference_immediately',
        int $quantity = 1,
        string $effectiveAt = 'immediately',
    ): array {
        $payload = [
            'product_id' => $productId,
            'quantity' => max(1, $quantity),
            'proration_billing_mode' => $prorationBillingMode,
            'effective_at' => $effectiveAt,
        ];

        $response = $this->http()->post(
            '/subscriptions/'.$subscriptionId.'/change-plan/preview',
            $payload,
        );

        if (! $response->successful()) {
            Log::warning('Dodo preview change-plan failed', [
                'subscription_id' => $subscriptionId,
                'product_id' => $productId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to preview the Dodo Payments plan change.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function changePlan(
        string $subscriptionId,
        string $productId,
        string $prorationBillingMode = 'difference_immediately',
        int $quantity = 1,
        string $effectiveAt = 'immediately',
        string $onPaymentFailure = 'prevent_change',
        ?array $metadata = null,
    ): array {
        $payload = [
            'product_id' => $productId,
            'quantity' => max(1, $quantity),
            'proration_billing_mode' => $prorationBillingMode,
            'effective_at' => $effectiveAt,
            'on_payment_failure' => $onPaymentFailure,
        ];

        if ($metadata !== null) {
            $payload['metadata'] = $metadata;
        }

        $response = $this->http()->post('/subscriptions/'.$subscriptionId.'/change-plan', $payload);

        if (! $response->successful()) {
            /** @var array{code?: string, message?: string}|null $body */
            $body = $response->json();
            $dodoMessage = is_array($body) && isset($body['message']) && is_string($body['message'])
                ? $body['message']
                : null;
            $dodoCode = is_array($body) && isset($body['code']) && is_string($body['code'])
                ? $body['code']
                : null;

            Log::warning('Dodo change-plan failed', [
                'subscription_id' => $subscriptionId,
                'product_id' => $productId,
                'status' => $response->status(),
                'body' => $body,
            ]);

            if ($dodoCode === 'PENDING_PLAN_CHANGE_EXISTS' || $dodoCode === 'PREVIOUS_PAYMENT_PENDING') {
                throw new RuntimeException(
                    $dodoMessage
                        ?? 'A previous plan-change payment is still processing. Wait a moment, then try again.',
                );
            }

            throw new RuntimeException(
                $dodoMessage ?? 'Unable to change the Dodo Payments subscription plan.',
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function getSubscription(string $subscriptionId): array
    {
        $response = $this->http()->get('/subscriptions/'.$subscriptionId);

        if (! $response->successful()) {
            Log::warning('Dodo get subscription failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to retrieve the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function createPaymentMethodUpdateSession(string $subscriptionId, string $returnUrl): array
    {
        $response = $this->http()->post('/subscriptions/'.$subscriptionId.'/update-payment-method', [
            'type' => 'new',
            'return_url' => $returnUrl,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo update-payment-method failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to open a Dodo Payments authentication session.');
        }

        /** @var array{payment_link?: string, payment_id?: string|null, client_secret?: string|null} $data */
        $data = $response->json() ?? [];
        $paymentLink = $data['payment_link'] ?? null;

        if (! is_string($paymentLink) || $paymentLink === '') {
            throw new RuntimeException('Dodo Payments did not return a payment link for authentication.');
        }

        $paymentId = isset($data['payment_id']) && is_string($data['payment_id']) ? $data['payment_id'] : null;

        return [
            'payment_link' => $paymentLink,
            'payment_id' => $paymentId,
            'session_id' => $paymentId ?? ('pm-update-'.substr(hash('sha256', $paymentLink), 0, 12)),
        ];
    }

    public function resumeSubscription(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'cancel_at_next_billing_date' => false,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo resume subscription failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to resume the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function cancelSubscriptionAtPeriodEnd(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'cancel_at_next_billing_date' => true,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo cancel-at-period-end failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to cancel the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function cancelSubscriptionNow(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'status' => 'cancelled',
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo immediate cancel failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to cancel the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function listSubscriptions(?string $customerId = null, ?string $status = null, int $pageSize = 50): array
    {
        $query = [
            'page_size' => min(100, max(1, $pageSize)),
            'page_number' => 0,
        ];

        if (filled($customerId)) {
            $query['customer_id'] = $customerId;
        }

        if (filled($status)) {
            $query['status'] = $status;
        }

        $response = $this->http()->get('/subscriptions', $query);

        if (! $response->successful()) {
            Log::warning('Dodo list subscriptions failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to list subscriptions from Dodo Payments.');
        }

        /** @var array{items?: list<array<string, mixed>>, data?: list<array<string, mixed>>} $body */
        $body = $response->json() ?? [];
        $items = $body['items'] ?? $body['data'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }
}
