<?php

namespace App\Services\Billing\DodoPayments;

use Illuminate\Support\Facades\Log;
use RuntimeException;

trait ManagesPayments
{
    public function getPayment(string $paymentId): array
    {
        $response = $this->http()->get('/payments/'.$paymentId);

        if (! $response->successful()) {
            Log::warning('Dodo get payment failed', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to retrieve the Dodo Payments charge.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function listPayments(
        ?string $customerId = null,
        ?string $subscriptionId = null,
        int $pageSize = 25,
        int $pageNumber = 0,
    ): array {
        $pageSize = min(100, max(1, $pageSize));
        $pageNumber = max(0, $pageNumber);

        $query = [
            'page_size' => $pageSize,
            'page_number' => $pageNumber,
            'status' => 'succeeded',
        ];

        if (filled($customerId)) {
            $query['customer_id'] = $customerId;
        }

        if (filled($subscriptionId)) {
            $query['subscription_id'] = $subscriptionId;
        }

        $response = $this->http()->get('/payments', $query);

        if (! $response->successful()) {
            Log::warning('Dodo list payments failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to list invoices from Dodo Payments.');
        }

        /** @var array{items?: list<array<string, mixed>>} $body */
        $body = $response->json() ?? [];
        $items = $body['items'] ?? [];
        $items = is_array($items) ? array_values(array_filter($items, 'is_array')) : [];

        return [
            'items' => $items,
            'page_number' => $pageNumber,
            'page_size' => $pageSize,
            'has_more' => count($items) >= $pageSize,
        ];
    }

    public function downloadInvoicePdf(string $paymentId): string
    {
        $response = $this->http()
            ->accept('application/pdf')
            ->get('/invoices/payments/'.$paymentId);

        if (! $response->successful()) {
            Log::warning('Dodo invoice download failed', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Unable to download invoice from Dodo Payments.');
        }

        return $response->body();
    }
}
