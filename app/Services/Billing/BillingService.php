<?php

namespace App\Services\Billing;

use App\Models\Organization;
use App\Services\Audit\AuditLogger;
use RuntimeException;

class BillingService
{
    use Concerns\HandlesCheckout;
    use Concerns\HandlesSubscriptionLifecycle;

    public function __construct(
        private readonly DodoPaymentsClient $dodo,
        private readonly PlanEntitlements $entitlements,
        private readonly AuditLogger $audit,
        private readonly BillingNotifier $notifier,
        private readonly BillingPaymentEventRecorder $paymentEvents,
    ) {}

    /**
     * @return array{checkout_url: string, session_id: string}
     */

    /**
     * Trust provider webhook: subscription cancelled / expired → Free immediately.
     */

    /**
     * Open checkout without a later failure/success — blocks starting another paid session.
     */

    /**
     * Checkout return URL reported a failed/cancelled attempt.
     * Does not change plan — only records + emails when webhooks are delayed/missing.
     *
     * @param  array{status: string, subscription_id?: string|null}  $payload
     */

    /**
     * @return array{
     *     data: list<array{
     *         id: string,
     *         status: string|null,
     *         currency: string|null,
     *         amount: int|null,
     *         created_at: string|null,
     *         invoice_url: string|null,
     *         subscription_id: string|null
     *     }>,
     *     current_page: int,
     *     last_page: int,
     *     per_page: int,
     *     total: int,
     *     from: int|null,
     *     to: int|null
     * }
     */
    public function listInvoices(Organization $organization, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        $empty = [
            'data' => [],
            'current_page' => $page,
            'last_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
            'from' => null,
            'to' => null,
        ];

        if (! $this->entitlements->billingEnabled() || ! $this->dodo->isConfigured()) {
            return $empty;
        }

        $organization->loadMissing(['billingCustomer', 'subscription']);
        $customerId = $organization->billingCustomer?->provider_customer_id;
        $subscriptionId = $organization->subscription?->provider_subscription_id;

        if (! filled($customerId) && ! filled($subscriptionId)) {
            return $empty;
        }

        try {
            $result = $this->dodo->listPayments(
                filled($customerId) ? $customerId : null,
                filled($customerId) ? null : $subscriptionId,
                $perPage,
                $page - 1,
            );
        } catch (RuntimeException) {
            return $empty;
        }

        $rows = [];
        foreach ($result['items'] as $payment) {
            $paymentId = $payment['payment_id'] ?? $payment['id'] ?? null;
            if (! is_string($paymentId) || $paymentId === '') {
                continue;
            }

            $amount = $payment['total_amount'] ?? null;
            $createdAt = $payment['created_at'] ?? null;
            $invoiceUrl = $payment['invoice_url'] ?? null;
            $currency = $payment['currency'] ?? null;
            $status = $payment['status'] ?? 'succeeded';
            $subId = $payment['subscription_id'] ?? null;

            $rows[] = [
                'id' => $paymentId,
                'status' => is_string($status) ? $status : null,
                'currency' => is_string($currency) ? $currency : null,
                'amount' => is_numeric($amount) ? (int) $amount : null,
                'created_at' => is_string($createdAt) ? $createdAt : null,
                'invoice_url' => is_string($invoiceUrl) ? $invoiceUrl : null,
                'subscription_id' => is_string($subId) ? $subId : null,
            ];
        }

        $count = count($rows);
        $hasMore = $result['has_more'];
        $lastPage = $hasMore ? $page + 1 : $page;
        $total = $hasMore
            ? ($page * $perPage) + 1
            : (($page - 1) * $perPage) + $count;

        return [
            'data' => $rows,
            'current_page' => $page,
            'last_page' => max(1, $lastPage),
            'per_page' => $perPage,
            'total' => $total,
            'from' => $count > 0 ? (($page - 1) * $perPage) + 1 : null,
            'to' => $count > 0 ? (($page - 1) * $perPage) + $count : null,
        ];
    }
}
