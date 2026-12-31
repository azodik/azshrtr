<?php

namespace App\Services\Billing\Concerns;

use App\Enums\BillingPaymentEventKind;
use App\Enums\SubscriptionStatus;
use App\Models\BillingPaymentEvent;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use RuntimeException;

trait HandlesCheckout
{
    public function startProCheckout(Organization $organization, User $user): array
    {
        if (! $this->entitlements->billingEnabled()) {
            throw ValidationException::withMessages([
                'billing' => ['Billing isn’t available right now. Please try again later.'],
            ]);
        }

        if (! $this->dodo->isConfigured()) {
            throw ValidationException::withMessages([
                'billing' => ['Payments aren’t set up on this workspace yet. Please try again later.'],
            ]);
        }

        $organization->loadMissing('subscription');

        // Never open a second paid checkout while already on Pro (avoids double charges).
        if ($this->entitlements->isPro($organization)) {
            if ($organization->subscription?->cancel_at !== null) {
                throw ValidationException::withMessages([
                    'billing' => ['You’re already on Pro. Choose Keep Pro on the Billing page if you want to stay subscribed.'],
                ]);
            }

            throw ValidationException::withMessages([
                'billing' => ['You’re already on Pro — no need to pay again.'],
            ]);
        }

        if ($this->hasOpenCheckout($organization)) {
            throw ValidationException::withMessages([
                'billing' => ['You already have a checkout in progress. Finish that payment, or wait a few minutes before starting again.'],
            ]);
        }

        $pro = BillingPlan::query()->where('slug', 'pro')->firstOrFail();

        try {
            $session = $this->dodo->createCheckoutSession($organization, $pro, $user);
        } catch (RuntimeException) {
            throw ValidationException::withMessages([
                'billing' => ['We couldn’t start checkout right now. Please try again in a moment.'],
            ]);
        }

        $subscription = $organization->subscription;
        if ($subscription === null) {
            OrganizationSubscription::query()->create([
                'organization_id' => $organization->id,
                'billing_plan_id' => $pro->id,
                'status' => SubscriptionStatus::Incomplete,
                'provider_checkout_session_id' => $session['session_id'],
            ]);
        } else {
            $subscription->forceFill([
                'provider_checkout_session_id' => $session['session_id'],
            ])->save();
        }

        $this->paymentEvents->record(
            BillingPaymentEventKind::CheckoutStarted,
            $organization,
            [
                'provider_event_id' => 'checkout_started:'.$session['session_id'],
                'provider_checkout_session_id' => $session['session_id'],
                'status' => 'started',
                'metadata' => [
                    'billing_plan_slug' => 'pro',
                ],
                'send_email' => false,
                'actor' => $user,
            ],
        );

        return $session;
    }

    private function hasOpenCheckout(Organization $organization): bool
    {
        $started = BillingPaymentEvent::query()
            ->where('organization_id', $organization->id)
            ->where('kind', BillingPaymentEventKind::CheckoutStarted)
            ->where('created_at', '>=', now()->subMinutes(20))
            ->latest('created_at')
            ->first();

        if ($started === null) {
            return false;
        }

        $resolved = BillingPaymentEvent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('kind', [
                BillingPaymentEventKind::PaymentSucceeded,
                BillingPaymentEventKind::PaymentFailed,
                BillingPaymentEventKind::CheckoutAbandoned,
            ])
            ->where('created_at', '>=', $started->created_at)
            ->exists();

        return ! $resolved;
    }

    public function recordCheckoutReturnFailure(
        Organization $organization,
        User $user,
        array $payload,
    ): void {
        $status = strtolower($payload['status']);
        if (! in_array($status, ['failed', 'cancelled', 'canceled'], true)) {
            return;
        }

        $subscriptionId = is_string($payload['subscription_id'] ?? null)
            ? $payload['subscription_id']
            : null;

        $subscription = $organization->subscription;
        if ($subscription !== null && filled($subscriptionId) && ! filled($subscription->provider_subscription_id)) {
            $subscription->forceFill([
                'provider_subscription_id' => $subscriptionId,
            ])->save();
        }

        $checkoutSessionId = $organization->subscription?->provider_checkout_session_id;
        $idempotencyKey = filled($subscriptionId)
            ? 'checkout_return_failed:'.$subscriptionId
            : 'checkout_return_failed:'.$organization->id.':'.now()->format('YmdHi');

        $this->paymentEvents->record(
            BillingPaymentEventKind::PaymentFailed,
            $organization,
            [
                'provider_event_id' => $idempotencyKey,
                'provider_subscription_id' => $subscriptionId,
                'provider_checkout_session_id' => $checkoutSessionId,
                'status' => $status,
                'metadata' => [
                    'source' => 'checkout_return',
                    'reported_by' => $user->id,
                ],
                'send_email' => ! $this->paymentEvents->alreadyEmailed(
                    BillingPaymentEventKind::PaymentFailed,
                    $organization,
                    null,
                    $subscriptionId,
                    $checkoutSessionId,
                ),
                'actor' => $user,
            ],
        );
    }
}
