<?php

namespace App\Console\Commands\Concerns;

use App\Services\Billing\DodoPaymentsClient;

trait ConfiguresDodoProducts
{
    private function syncProduct(DodoPaymentsClient $dodo, string $productId): void
    {
        $dodo->updateProduct($productId, [
            'name' => $this->pro['name'],
            'description' => $this->pro['description'],
            'price' => [
                'type' => 'recurring_price',
                'price' => $this->pro['price_cents'],
                'currency' => strtoupper((string) config('billing.currency', 'USD')),
                'discount' => 0,
                'purchasing_power_parity' => false,
                'payment_frequency_count' => 1,
                'payment_frequency_interval' => 'Year',
                'subscription_period_count' => 1,
                'subscription_period_interval' => 'Year',
                'trial_period_days' => 0,
            ],
            'metadata' => [
                'azshrtr_plan_slug' => 'pro',
                'azshrtr_product' => 'true',
            ],
        ]);
    }

    private function findExistingProduct(array $products): ?string
    {
        foreach ($products as $product) {
            $metadata = $product['metadata'] ?? [];
            $metaSlug = is_array($metadata) ? ($metadata['azshrtr_plan_slug'] ?? null) : null;
            $productName = $product['name'] ?? null;
            $id = $product['product_id'] ?? $product['id'] ?? null;

            if (! is_string($id) || $id === '') {
                continue;
            }

            if ($metaSlug === 'pro' || $productName === $this->pro['name']) {
                return $id;
            }
        }

        return null;
    }

    private function productPayload(): array
    {
        $currency = strtoupper((string) config('billing.currency', 'USD'));

        return [
            'name' => $this->pro['name'],
            'description' => $this->pro['description'],
            'tax_category' => 'saas',
            'price' => [
                'type' => 'recurring_price',
                'price' => $this->pro['price_cents'],
                'currency' => $currency,
                'discount' => 0,
                'purchasing_power_parity' => false,
                'payment_frequency_count' => 1,
                'payment_frequency_interval' => 'Year',
                'subscription_period_count' => 1,
                'subscription_period_interval' => 'Year',
                'trial_period_days' => 0,
            ],
            'metadata' => [
                'azshrtr_plan_slug' => 'pro',
                'azshrtr_product' => 'true',
            ],
        ];
    }
}
