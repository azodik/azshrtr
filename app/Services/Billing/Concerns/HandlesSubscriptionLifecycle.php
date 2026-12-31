<?php

namespace App\Services\Billing\Concerns;

use App\Enums\AuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\BillingCustomer;
use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use RuntimeException;

trait HandlesSubscriptionLifecycle
{
    public function applyPro(
        Organization $organization,
        ?string $dodoSubscriptionId = null,
        ?string $dodoCustomerId = null,
        bool $notify = true,
    ): void {
        $wasPro = $this->entitlements->isPro($organization);
        $pro = BillingPlan::query()->where('slug', 'pro')->firstOrFail();
        $subscription = $organization->subscription;

        if ($dodoCustomerId !== null && $dodoCustomerId !== '') {
            BillingCustomer::query()->updateOrCreate(
                ['organization_id' => $organization->id],
                [
                    'provider' => 'dodo',
                    'provider_customer_id' => $dodoCustomerId,
                ],
            );
        }

        if ($subscription === null) {
            OrganizationSubscription::query()->create([
                'organization_id' => $organization->id,
                'billing_plan_id' => $pro->id,
                'status' => SubscriptionStatus::Active,
                'provider_subscription_id' => $dodoSubscriptionId,
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
            ]);
        } else {
            $subscription->forceFill([
                'billing_plan_id' => $pro->id,
                'status' => SubscriptionStatus::Active,
                'provider_subscription_id' => $dodoSubscriptionId ?? $subscription->provider_subscription_id,
                'cancelled_at' => null,
                'cancel_at' => null,
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
            ])->save();
        }

        $organization->unsetRelation('subscription');
        $this->audit->log(AuditAction::BillingUpgraded, null, $organization, 'subscription', $organization->id);

        if ($notify && ! $wasPro) {
            $this->notifier->notifyUpgraded($organization->fresh() ?? $organization);
        }
    }

    public function scheduleCancel(Organization $organization, User $user): void
    {
        $organization->loadMissing('subscription.plan');
        $subscription = $organization->subscription;
        if ($subscription === null || $subscription->plan?->isFree()) {
            throw ValidationException::withMessages([
                'billing' => ['No active Pro subscription to cancel.'],
            ]);
        }

        if ($subscription->cancel_at !== null) {
            throw ValidationException::withMessages([
                'billing' => ['A downgrade is already scheduled for the end of this billing period.'],
            ]);
        }

        if (filled($subscription->provider_subscription_id) && $this->dodo->isConfigured()) {
            try {
                $this->dodo->cancelSubscriptionAtPeriodEnd($subscription->provider_subscription_id);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages([
                    'billing' => [$e->getMessage()],
                ]);
            }
        }

        $cancelAt = $subscription->current_period_end ?? now();

        $subscription->forceFill([
            'cancel_at' => $cancelAt,
            'cancelled_at' => now(),
        ])->save();

        $this->audit->log(AuditAction::BillingCancelled, $user, $organization, 'subscription', $subscription->id);
        $this->notifier->notifyDowngradeScheduled($organization, $cancelAt);
    }

    public function resumePro(Organization $organization, User $user): void
    {
        $organization->loadMissing('subscription.plan');
        $subscription = $organization->subscription;
        if (
            $subscription === null
            || $subscription->plan?->isFree()
            || $subscription->cancel_at === null
        ) {
            throw ValidationException::withMessages([
                'billing' => ['There is no scheduled downgrade to cancel.'],
            ]);
        }

        if (filled($subscription->provider_subscription_id) && $this->dodo->isConfigured()) {
            try {
                $this->dodo->resumeSubscription($subscription->provider_subscription_id);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages([
                    'billing' => [$e->getMessage()],
                ]);
            }
        }

        $subscription->forceFill([
            'cancel_at' => null,
            'cancelled_at' => null,
        ])->save();

        $this->audit->log(AuditAction::BillingUpgraded, $user, $organization, 'subscription', $subscription->id);
    }

    public function applyScheduledCancellations(): int
    {
        $count = 0;
        OrganizationSubscription::query()
            ->with('organization')
            ->whereNotNull('cancel_at')
            ->where('cancel_at', '<=', now())
            ->where('status', SubscriptionStatus::Active)
            ->each(function (OrganizationSubscription $subscription) use (&$count): void {
                $organization = $subscription->organization;
                if ($organization !== null) {
                    $this->downgradeToFree($organization, notify: true);
                    $count++;
                }
            });

        return $count;
    }

    public function applyProviderCancellation(Organization $organization): void
    {
        $organization->loadMissing('subscription.plan');
        $subscription = $organization->subscription;
        if ($subscription === null || $subscription->plan?->isFree()) {
            return;
        }

        $subscriptionId = $subscription->id;
        $this->downgradeToFree($organization, notify: true);
        $this->audit->log(
            AuditAction::BillingCancelled,
            null,
            $organization,
            'subscription',
            $subscriptionId,
        );
    }

    private function downgradeToFree(Organization $organization, bool $notify): void
    {
        $free = BillingPlan::query()->where('slug', 'free')->first();
        if ($free === null) {
            return;
        }

        $subscription = $organization->subscription;
        if ($subscription === null) {
            return;
        }

        $subscription->forceFill([
            'billing_plan_id' => $free->id,
            'status' => SubscriptionStatus::Cancelled,
            'cancel_at' => null,
            'cancelled_at' => $subscription->cancelled_at ?? now(),
        ])->save();

        $organization->unsetRelation('subscription');

        if ($notify) {
            $this->notifier->notifyDowngraded($organization);
        }
    }
}
