import { Check, Crown, Sparkles } from 'lucide-react';
import { Link } from 'react-router';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import type { SelectedPlan } from '@/lib/planIntent';

export function PlanPickerPanel({
    orgId,
    selected,
    billingEnabled,
    pending,
    verifying,
    onChoose,
    onContinueFree,
    onCheckout,
}: {
    orgId: string;
    selected: SelectedPlan;
    billingEnabled: boolean;
    pending: boolean;
    verifying: boolean;
    onChoose: (plan: SelectedPlan) => void;
    onContinueFree: () => void;
    onCheckout: () => void;
}) {
    const { t } = useI18n();

    return (
        <div className="console-panel space-y-4 p-4 sm:p-5">
            <div>
                <p className="text-sm text-ink-soft">{t('console.billing.plan_from_pricing')}</p>
                <p className="mt-1 text-lg font-semibold text-ink">
                    {t(
                        selected === 'pro'
                            ? 'console.billing.selected_pro'
                            : 'console.billing.selected_free',
                    )}
                </p>
            </div>

            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant={selected === 'free' ? 'default' : 'outline'}
                    onClick={() => onChoose('free')}
                >
                    <Check className="h-4 w-4" aria-hidden="true" />
                    {t('console.billing.plan_free')}
                </Button>
                <Button
                    type="button"
                    variant={selected === 'pro' ? 'default' : 'outline'}
                    onClick={() => onChoose('pro')}
                >
                    <Crown className="h-4 w-4" aria-hidden="true" />
                    {t('console.billing.plan_pro')}
                </Button>
            </div>

            {selected === 'pro' ? (
                billingEnabled ? (
                    <Button
                        type="button"
                        disabled={pending || verifying}
                        onClick={onCheckout}
                        className="w-full sm:w-auto"
                    >
                        <Sparkles className="h-4 w-4" aria-hidden="true" />
                        {pending ? t('common.loading') : t('console.billing.continue_pro_checkout')}
                    </Button>
                ) : (
                    <p className="text-sm text-ink-soft">
                        {t('console.billing.self_host_disabled')}
                    </p>
                )
            ) : (
                <Button type="button" onClick={onContinueFree} className="w-full sm:w-auto">
                    <Check className="h-4 w-4" aria-hidden="true" />
                    {t('console.billing.continue_free')}
                </Button>
            )}

            <p className="text-xs text-ink-soft">
                {t('console.billing.change_anytime')}{' '}
                <Link to={`/${orgId}`} className="text-teal hover:underline">
                    {t('console.billing.skip_for_now')}
                </Link>
            </p>
        </div>
    );
}
