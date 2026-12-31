<?php

namespace App\Services\Billing;

use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DodoPaymentsClient
{
    use DodoPayments\ManagesPayments;
    use DodoPayments\ManagesProducts;
    use DodoPayments\ManagesSubscriptions;
    use DodoPayments\ManagesWebhooks;

    public function isConfigured(): bool
    {
        return filled(config('billing.dodo.api_key'));
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('billing.dodo.base_url'), '/');
    }

    /**
     * @return array{checkout_url: string, session_id: string}
     */
    public function createCheckoutSession(
        Organization $organization,
        BillingPlan $plan,
        User $actor,
    ): array {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Dodo Payments is not configured. Set DODO_PAYMENTS_API_KEY.');
        }

        if (! filled($plan->dodo_product_id)) {
            throw new RuntimeException("Plan [{$plan->slug}] has no Dodo product ID configured.");
        }

        $payload = [
            'product_cart' => [
                [
                    'product_id' => $plan->dodo_product_id,
                    'quantity' => 1,
                ],
            ],
            'customer' => [
                'email' => $organization->billing_email ?: $actor->email,
                'name' => $actor->name,
            ],
            'return_url' => $this->checkoutReturnUrl($organization),
            'metadata' => [
                'organization_id' => $organization->id,
                'billing_plan_id' => $plan->id,
                'billing_plan_slug' => $plan->slug,
            ],
        ];

        $response = $this->http()->post('/checkouts', $payload);

        if (! $response->successful()) {
            Log::warning('Dodo checkout session failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to create Dodo Payments checkout session.');
        }

        /** @var array{checkout_url?: string, url?: string, session_id?: string, id?: string} $data */
        $data = $response->json();

        $checkoutUrl = $data['checkout_url'] ?? $data['url'] ?? null;
        $sessionId = $data['session_id'] ?? $data['id'] ?? null;

        if (! is_string($checkoutUrl) || ! is_string($sessionId)) {
            throw new RuntimeException('Unexpected Dodo Payments checkout response.');
        }

        return [
            'checkout_url' => $checkoutUrl,
            'session_id' => $sessionId,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */

    /**
     * @return array<string, mixed>
     */

    /**
     * @return list<array<string, mixed>>
     */

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */

    /**
     * Preview a plan change charge without committing.
     *
     * @param  'prorated_immediately'|'full_immediately'|'difference_immediately'|'do_not_bill'  $prorationBillingMode
     * @param  'immediately'|'next_billing_date'  $effectiveAt
     * @return array<string, mixed>
     */

    /**
     * Change an existing subscription's product (upgrade/downgrade).
     *
     * @param  'prorated_immediately'|'full_immediately'|'difference_immediately'|'do_not_bill'  $prorationBillingMode
     * @param  'immediately'|'next_billing_date'  $effectiveAt
     * @param  'prevent_change'|'apply_change'  $onPaymentFailure
     * @param  array<string, string|int|float|bool>|null  $metadata
     * @return array<string, mixed>
     */

    /**
     * @return array<string, mixed>
     */

    /**
     * @return array<string, mixed>
     */

    /**
     * Open a hosted payment-method session (used when an off-session upgrade charge needs 3DS / a new card).
     *
     * @return array{payment_link: string, payment_id: string|null, session_id: string}
     */

    /**
     * Resume a subscription that was set to cancel at the next billing date.
     *
     * @return array<string, mixed>
     */

    /**
     * Schedule cancellation at the next billing date (keeps access until then).
     *
     * @return array<string, mixed>
     */

    /**
     * End a subscription immediately (no further charges; remaining period forfeited).
     *
     * @return array<string, mixed>
     */

    /**
     * @return list<array<string, mixed>>
     */

    /**
     * @return array{items: list<array<string, mixed>>, page_number: int, page_size: int, has_more: bool}
     */
    private function http(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Dodo Payments is not configured. Set DODO_PAYMENTS_API_KEY.');
        }

        return Http::withToken((string) config('billing.dodo.api_key'))
            ->acceptJson()
            ->asJson()
            ->baseUrl($this->baseUrl())
            ->timeout(30);
    }

    private function checkoutReturnUrl(Organization $organization): string
    {
        $configured = (string) config('billing.dodo.return_url');
        $template = filled($configured)
            ? $configured
            : rtrim((string) config('app.url'), '/').'/console/{organization_id}/billing';

        $base = str_replace(
            ['{organization_id}', '{organizationId}'],
            $organization->id,
            $template,
        );

        $separator = str_contains($base, '?') ? '&' : '?';

        return $base.$separator.'checkout=pending';
    }
}
