<?php

namespace App\Jobs\Concerns;

use App\Enums\BillingPaymentEventKind;
use App\Models\BillingCustomer;
use App\Models\BillingPaymentEvent;
use App\Models\Organization;
use App\Models\OrganizationSubscription;

trait ParsesDodoWebhookPayload
{
    private function resolveOrganization(array $data, array $metadata, string $type): ?Organization
    {
        $organizationId = $metadata['organization_id'] ?? null;
        if (is_string($organizationId) && $organizationId !== '') {
            return Organization::query()->find($organizationId);
        }

        $checkoutSessionId = $this->checkoutSessionIdFrom($data)
            ?? ($this->isAbandonedCheckoutEvent($type)
                ? ($this->stringOrNull($data['checkout_id'] ?? null) ?? $this->stringOrNull($data['id'] ?? null))
                : null);

        if ($checkoutSessionId !== null) {
            $subscription = OrganizationSubscription::query()
                ->with('organization')
                ->where('provider_checkout_session_id', $checkoutSessionId)
                ->first();
            if ($subscription?->organization !== null) {
                return $subscription->organization;
            }
        }

        $subscriptionId = $this->stringOrNull($data['subscription_id'] ?? null);
        if ($subscriptionId === null && $this->isSubscriptionPayload($type)) {
            $subscriptionId = $this->stringOrNull($data['id'] ?? null);
        }

        if ($subscriptionId !== null) {
            $subscription = OrganizationSubscription::query()
                ->with('organization')
                ->where('provider_subscription_id', $subscriptionId)
                ->first();
            if ($subscription?->organization !== null) {
                return $subscription->organization;
            }
        }

        $customerId = $this->customerIdFrom($data);
        if ($customerId !== null) {
            return BillingCustomer::query()
                ->with('organization')
                ->where('provider_customer_id', $customerId)
                ->first()
                ?->organization;
        }

        $paymentId = $this->stringOrNull($data['payment_id'] ?? null);
        if ($paymentId !== null && $this->isRefundEvent($type)) {
            $prior = BillingPaymentEvent::query()
                ->with('organization')
                ->where('provider_payment_id', $paymentId)
                ->whereNotNull('organization_id')
                ->latest('created_at')
                ->first();
            if ($prior?->organization !== null) {
                return $prior->organization;
            }

            $subscription = OrganizationSubscription::query()
                ->with('organization')
                ->where('provider_subscription_id', $paymentId)
                ->first();
            if ($subscription?->organization !== null) {
                return $subscription->organization;
            }
        }

        return null;
    }

    private function customerIdFrom(array $data): ?string
    {
        return $this->stringOrNull($data['customer_id'] ?? null)
            ?? $this->stringOrNull(
                is_array($data['customer'] ?? null)
                    ? ($data['customer']['customer_id'] ?? null)
                    : null,
            );
    }

    private function paymentIdFrom(array $data, string $type): ?string
    {
        return $this->stringOrNull($data['payment_id'] ?? null)
            ?? (str_contains($type, 'payment.')
                ? $this->stringOrNull($data['id'] ?? null)
                : null);
    }

    private function checkoutSessionIdFrom(array $data): ?string
    {
        return $this->stringOrNull($data['checkout_session_id'] ?? null)
            ?? $this->stringOrNull($data['session_id'] ?? null)
            ?? $this->stringOrNull($data['checkout_id'] ?? null);
    }

    private function isUpgradeEvent(string $type): bool
    {
        return str_contains($type, 'subscription.active')
            || str_contains($type, 'payment.succeeded')
            || str_contains($type, 'checkout.completed')
            || str_contains($type, 'abandoned_checkout.recovered');
    }

    private function isPaymentFailedEvent(string $type): bool
    {
        return str_contains($type, 'payment.failed')
            || str_contains($type, 'subscription.failed')
            || str_contains($type, 'payment.cancelled')
            || str_contains($type, 'payment.canceled');
    }

    private function isAbandonedCheckoutEvent(string $type): bool
    {
        return str_contains($type, 'abandoned_checkout.detected');
    }

    private function isRefundEvent(string $type): bool
    {
        return str_contains($type, 'refund.');
    }

    private function isCancelEvent(string $type): bool
    {
        return str_contains($type, 'subscription.cancelled')
            || str_contains($type, 'subscription.canceled')
            || str_contains($type, 'subscription.expired');
    }

    private function isSubscriptionPayload(string $type): bool
    {
        return str_contains($type, 'subscription.');
    }

    private function refundIdFrom(array $data): ?string
    {
        return $this->stringOrNull($data['refund_id'] ?? null)
            ?? $this->stringOrNull($data['id'] ?? null);
    }

    private function refundEventKinds(string $type, string $status, bool $includeInitiatedOnSuccess): array
    {
        if (
            str_contains($type, 'refund.failed')
            || $status === 'failed'
        ) {
            return [];
        }

        if (
            str_contains($type, 'refund.pending')
            || str_contains($type, 'refund.created')
            || str_contains($type, 'refund.initiated')
            || in_array($status, ['pending', 'review'], true)
        ) {
            return [BillingPaymentEventKind::RefundInitiated];
        }

        if (
            str_contains($type, 'refund.succeeded')
            || $status === 'succeeded'
        ) {
            $kinds = [];
            if ($includeInitiatedOnSuccess) {
                $kinds[] = BillingPaymentEventKind::RefundInitiated;
            }
            $kinds[] = BillingPaymentEventKind::RefundSucceeded;

            return $kinds;
        }

        if ($status !== '') {
            return [BillingPaymentEventKind::RefundInitiated];
        }

        return [];
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
