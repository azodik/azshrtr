import { Check, Sparkles } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { formatWhen } from '@/lib/format';
import type { BillingInfo } from './types';

export function CurrentPlanPanel({
    info,
    pending,
    verifying,
    onCheckout,
    onDowngrade,
    onKeepPro,
}: {
    info: BillingInfo;
    pending: boolean;
    verifying: boolean;
    onCheckout: () => void;
    onDowngrade: () => void;
    onKeepPro: () => void;
}) {
    const { t } = useI18n();
    const isPro = info.plan.slug === 'pro';
    const cancelAt = info.subscription?.cancel_at ?? null;
    const periodEnd = info.subscription?.current_period_end ?? null;
    const canManageBilling = info.can_manage_billing === true;

    return (
        <div className="console-panel space-y-5 p-4 sm:p-5">
            <div className="space-y-1">
                <p className="text-sm text-ink-soft">{t('console.billing.current_plan')}</p>
                <p className="font-display text-xl font-semibold sm:text-2xl">{info.plan.name}</p>
            </div>

            {isPro && periodEnd ? (
                <p className="text-sm text-ink-soft">
                    {cancelAt
                        ? t('console.billing.pro_until_cancel', { when: formatWhen(cancelAt) })
                        : t('console.billing.pro_renews', { when: formatWhen(periodEnd) })}
                </p>
            ) : null}

            {!info.billing_enabled ? (
                <p className="text-sm text-ink-soft">{t('console.billing.billing_disabled')}</p>
            ) : null}

            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                {info.billing_enabled && !isPro && canManageBilling ? (
                    <Button
                        type="button"
                        disabled={pending || verifying}
                        onClick={onCheckout}
                        className="w-full sm:w-auto"
                    >
                        <Sparkles className="h-4 w-4" aria-hidden="true" />
                        {pending ? t('common.loading') : t('console.billing.upgrade_pro')}
                    </Button>
                ) : null}

                {info.billing_enabled && isPro && !cancelAt ? (
                    <>
                        <p className="w-full text-sm text-success">{t('console.billing.on_pro')}</p>
                        {canManageBilling ? (
                            <Button
                                type="button"
                                variant="outline"
                                disabled={pending}
                                onClick={onDowngrade}
                                className="w-full sm:w-auto"
                            >
                                <Check className="h-4 w-4" aria-hidden="true" />
                                {t('console.billing.downgrade_free')}
                            </Button>
                        ) : null}
                    </>
                ) : null}

                {info.billing_enabled && isPro && cancelAt ? (
                    <>
                        <p className="w-full text-sm text-ink-soft">
                            {t('console.billing.downgrade_pending', { when: formatWhen(cancelAt) })}
                        </p>
                        {canManageBilling ? (
                            <Button
                                type="button"
                                disabled={pending}
                                onClick={onKeepPro}
                                className="w-full sm:w-auto"
                            >
                                <Sparkles className="h-4 w-4" aria-hidden="true" />
                                {pending ? t('common.loading') : t('console.billing.keep_pro')}
                            </Button>
                        ) : null}
                    </>
                ) : null}
            </div>

            <div className="grid gap-3 border-t border-mist/60 pt-4 sm:grid-cols-2">
                <div className="rounded-[var(--radius-control)] border border-mist/70 p-4">
                    <p className="font-display text-base font-semibold">
                        {t('console.billing.plan_free')}
                    </p>
                    <p className="mt-1 text-sm text-ink-soft">{t('console.billing.free_blurb')}</p>
                    {!isPro ? (
                        <p className="mt-3 text-xs font-semibold tracking-wide text-teal uppercase">
                            {t('console.billing.current_badge')}
                        </p>
                    ) : null}
                </div>
                <div className="rounded-[var(--radius-control)] border border-mist/70 p-4">
                    <p className="font-display text-base font-semibold">
                        {t('console.billing.plan_pro')}
                    </p>
                    <p className="mt-1 text-sm text-ink-soft">{t('console.billing.pro_blurb')}</p>
                    {isPro ? (
                        <p className="mt-3 text-xs font-semibold tracking-wide text-teal uppercase">
                            {t('console.billing.current_badge')}
                        </p>
                    ) : null}
                </div>
            </div>
        </div>
    );
}
