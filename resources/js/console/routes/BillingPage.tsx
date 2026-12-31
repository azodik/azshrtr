import { useEffect, useRef, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router';
import { ConfirmDelete } from '@/components/ConfirmDelete';
import { ListSkeleton } from '@/components/ListSkeleton';
import { PageHeader } from '@/components/PageHeader';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiGet, apiPost } from '@/lib/api';
import { formatWhen } from '@/lib/format';
import {
    emptyPaginationMeta,
    metaFromPaginated,
    type Paginated,
    type PaginationMeta,
    paginationQuery,
} from '@/lib/pagination';
import {
    clearSelectedPlan,
    normalizePlan,
    readSelectedPlan,
    type SelectedPlan,
    writeSelectedPlan,
} from '@/lib/planIntent';
import { toast } from '@/lib/toast';
import { useActiveOrg } from '@/workspace/useActiveOrg';
import { CurrentPlanPanel } from './billing/CurrentPlanPanel';
import { InvoicePanel } from './billing/InvoicePanel';
import { PlanPickerPanel } from './billing/PlanPickerPanel';
import {
    type BillingInfo,
    type InvoiceRow,
    readStoredCheckoutStatus,
    type SubscriptionInfo,
    VERIFY_MAX_MS,
    VERIFY_POLL_MS,
    writeStoredCheckoutStatus,
} from './billing/types';

export function BillingPage() {
    const { t } = useI18n();
    const org = useActiveOrg();
    const orgId = org?.id;
    const navigate = useNavigate();
    const [searchParams, setSearchParams] = useSearchParams();
    const intentFromUrl = normalizePlan(searchParams.get('intent'));
    const checkoutPending = searchParams.get('checkout') === 'pending';
    const returnStatus = (searchParams.get('status') ?? '').toLowerCase();
    const returnSubscriptionId = searchParams.get('subscription_id');
    const returnFailed =
        returnStatus === 'failed' || returnStatus === 'cancelled' || returnStatus === 'canceled';
    const returnSucceeded = ['succeeded', 'success', 'active', 'paid', 'completed'].includes(
        returnStatus,
    );
    const storedStatus = orgId ? readStoredCheckoutStatus(orgId) : null;
    const [selected, setSelected] = useState<SelectedPlan | null>(
        () => intentFromUrl ?? readSelectedPlan(),
    );
    const [info, setInfo] = useState<BillingInfo | null>(null);
    const [pending, setPending] = useState(false);
    const [confirmDowngrade, setConfirmDowngrade] = useState(false);
    const [verifying, setVerifying] = useState(
        () => (checkoutPending && !returnFailed) || returnSucceeded || storedStatus === 'verifying',
    );
    const [checkoutFailed, setCheckoutFailed] = useState(
        () => returnFailed || storedStatus === 'failed',
    );
    const [checkoutSucceeded, setCheckoutSucceeded] = useState(() => storedStatus === 'succeeded');
    const returnHandled = useRef(false);
    const [invoicePage, setInvoicePage] = useState(1);
    const [invoicePerPage, setInvoicePerPage] = useState(10);
    const [invoices, setInvoices] = useState<InvoiceRow[]>([]);
    const [invoiceMeta, setInvoiceMeta] = useState<PaginationMeta>(emptyPaginationMeta(10));
    const [invoicesLoading, setInvoicesLoading] = useState(false);
    const verifyStartedAt = useRef<number | null>(null);

    const refreshBilling = async (): Promise<BillingInfo | null> => {
        if (!orgId) {
            return null;
        }
        const data = await apiGet<BillingInfo>(`/api/v1/organizations/${orgId}/billing`);
        setInfo(data);
        return data;
    };

    const loadInvoices = async (page: number, perPage: number) => {
        if (!orgId) {
            return;
        }
        setInvoicesLoading(true);
        try {
            const payload = await apiGet<Paginated<InvoiceRow>>(
                `/api/v1/organizations/${orgId}/billing/invoices${paginationQuery(page, perPage)}`,
            );
            setInvoices(payload.data);
            setInvoiceMeta(metaFromPaginated(payload));
        } catch {
            setInvoices([]);
            setInvoiceMeta(emptyPaginationMeta(perPage));
        } finally {
            setInvoicesLoading(false);
        }
    };

    // biome-ignore lint/correctness/useExhaustiveDependencies: org-scoped bootstrap; avoid unstable fn deps
    useEffect(() => {
        if (!orgId) {
            return;
        }
        void refreshBilling();
    }, [orgId]);

    // biome-ignore lint/correctness/useExhaustiveDependencies: pagination + billing gate; avoid unstable fn deps
    useEffect(() => {
        if (!orgId || !info?.billing_enabled) {
            return;
        }
        void loadInvoices(invoicePage, invoicePerPage);
    }, [orgId, info?.billing_enabled, invoicePage, invoicePerPage]);

    useEffect(() => {
        if (intentFromUrl) {
            writeSelectedPlan(intentFromUrl);
            setSelected(intentFromUrl);
        }
    }, [intentFromUrl]);

    useEffect(() => {
        if (returnHandled.current) {
            return;
        }

        const hasReturnParams =
            checkoutPending ||
            returnStatus !== '' ||
            returnSubscriptionId !== null ||
            searchParams.has('email');

        if (!hasReturnParams) {
            return;
        }

        returnHandled.current = true;

        const next = new URLSearchParams(searchParams);
        next.delete('checkout');
        next.delete('status');
        next.delete('subscription_id');
        next.delete('email');
        setSearchParams(next, { replace: true });

        if (returnFailed) {
            setVerifying(false);
            setCheckoutFailed(true);
            setCheckoutSucceeded(false);
            if (orgId) {
                writeStoredCheckoutStatus(orgId, 'failed');
                void apiPost(`/api/v1/organizations/${orgId}/billing/checkout-return`, {
                    status: returnStatus || 'failed',
                    subscription_id: returnSubscriptionId,
                }).catch(() => {
                    // Banner still shows; webhook/email may arrive later.
                });
            }
            return;
        }

        // Success/pending return: poll for webhook-driven plan update only.
        setCheckoutFailed(false);
        setCheckoutSucceeded(false);
        setVerifying(true);
        verifyStartedAt.current = Date.now();
        if (orgId) {
            writeStoredCheckoutStatus(orgId, 'verifying');
            if (returnSucceeded || returnSubscriptionId) {
                void apiPost(`/api/v1/organizations/${orgId}/billing/checkout-return`, {
                    status: returnStatus || 'succeeded',
                    subscription_id: returnSubscriptionId,
                }).catch(() => {
                    // Plan still only updates via webhook.
                });
            }
        }
    }, [
        checkoutPending,
        returnFailed,
        returnSucceeded,
        returnStatus,
        returnSubscriptionId,
        orgId,
        searchParams,
        setSearchParams,
    ]);

    // biome-ignore lint/correctness/useExhaustiveDependencies: poll while verifying; avoid unstable fn/t deps
    useEffect(() => {
        if (!verifying || !orgId || checkoutFailed) {
            return;
        }

        let cancelled = false;
        let timer: ReturnType<typeof setTimeout> | undefined;

        const poll = async () => {
            if (cancelled) {
                return;
            }

            try {
                const data = await refreshBilling();
                if (cancelled) {
                    return;
                }

                if (data?.plan.slug === 'pro') {
                    setVerifying(false);
                    setCheckoutSucceeded(true);
                    writeStoredCheckoutStatus(orgId, 'succeeded');
                    toast.success(t('console.billing.payment_verified'), {
                        description: t('console.billing.payment_verified_description'),
                    });
                    void loadInvoices(invoicePage, invoicePerPage);
                    return;
                }
            } catch {
                // Keep verifying — plan only updates via webhook.
            }

            const started = verifyStartedAt.current ?? Date.now();
            if (Date.now() - started >= VERIFY_MAX_MS) {
                setVerifying(false);
                toast.info(t('console.billing.payment_verify_timeout'), {
                    description: t('console.billing.payment_verify_timeout_description'),
                });
                return;
            }

            timer = setTimeout(() => {
                void poll();
            }, VERIFY_POLL_MS);
        };

        void poll();

        return () => {
            cancelled = true;
            if (timer) {
                clearTimeout(timer);
            }
        };
    }, [verifying, orgId, checkoutFailed]);

    const choosePlan = (plan: SelectedPlan) => {
        writeSelectedPlan(plan);
        setSelected(plan);
        setSearchParams({ intent: plan }, { replace: true });
    };

    const continueWithFree = () => {
        clearSelectedPlan();
        setSelected(null);
        if (orgId) {
            void navigate(`/${orgId}`, { replace: true });
        }
    };

    const checkout = async () => {
        if (!orgId) {
            return;
        }
        setPending(true);
        try {
            const data = await apiPost<{ checkout_url: string }>(
                `/api/v1/organizations/${orgId}/billing/checkout`,
            );
            clearSelectedPlan();
            window.location.href = data.checkout_url;
        } catch (err) {
            toast.error(t('console.billing.checkout_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.billing.checkout_error_description'),
            });
        } finally {
            setPending(false);
        }
    };

    const scheduleDowngrade = async () => {
        if (!orgId) {
            return;
        }
        setPending(true);
        try {
            const data = await apiPost<{
                subscription: SubscriptionInfo | null;
                plan: { name: string; slug: string };
            }>(`/api/v1/organizations/${orgId}/billing/cancel`);
            setInfo((prev) =>
                prev
                    ? {
                          ...prev,
                          plan: data.plan,
                          subscription: data.subscription,
                      }
                    : prev,
            );
            toast.success(t('console.billing.downgrade_scheduled_notice'), {
                description: t('console.billing.downgrade_scheduled_description'),
            });
            void refreshBilling();
        } catch (err) {
            toast.error(t('console.billing.downgrade_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.billing.downgrade_error_description'),
            });
            throw err;
        } finally {
            setPending(false);
        }
    };

    const keepPro = async () => {
        if (!orgId) {
            return;
        }
        setPending(true);
        try {
            const data = await apiPost<{
                subscription: SubscriptionInfo | null;
                plan: { name: string; slug: string };
            }>(`/api/v1/organizations/${orgId}/billing/resume`);
            setInfo((prev) =>
                prev
                    ? {
                          ...prev,
                          plan: data.plan,
                          subscription: data.subscription,
                      }
                    : prev,
            );
            toast.success(t('console.billing.keep_pro_notice'), {
                description: t('console.billing.keep_pro_description'),
            });
            void refreshBilling();
        } catch (err) {
            toast.error(t('console.billing.resume_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.billing.resume_error_description'),
            });
        } finally {
            setPending(false);
        }
    };

    const isPro = info?.plan.slug === 'pro';
    const periodEnd = info?.subscription?.current_period_end ?? null;
    const canManageBilling = info?.can_manage_billing === true;
    const showPlanPicker = selected !== null && !isPro && canManageBilling;

    return (
        <section className="space-y-6">
            <PageHeader
                title={t('console.billing.title')}
                description={t('console.billing.description')}
            />

            {checkoutFailed ? (
                <div
                    className="rounded-[var(--radius-control)] border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-ink"
                    role="alert"
                >
                    {t('console.billing.payment_failed_return')}
                </div>
            ) : null}

            {checkoutSucceeded && !verifying && !checkoutFailed ? (
                <div
                    className="rounded-[var(--radius-control)] border border-teal/30 bg-teal/10 px-4 py-3 text-sm text-ink"
                    role="status"
                >
                    {t('console.billing.payment_verified')}
                </div>
            ) : null}

            {verifying && !checkoutFailed ? (
                <div
                    className="rounded-[var(--radius-control)] border border-teal/30 bg-teal/10 px-4 py-3 text-sm text-ink"
                    role="status"
                >
                    {t('console.billing.payment_verifying')}
                </div>
            ) : null}

            {showPlanPicker && selected !== null ? (
                <PlanPickerPanel
                    orgId={orgId ?? ''}
                    selected={selected}
                    billingEnabled={info?.billing_enabled === true}
                    pending={pending}
                    verifying={verifying}
                    onChoose={choosePlan}
                    onContinueFree={continueWithFree}
                    onCheckout={() => void checkout()}
                />
            ) : null}

            {info === null ? (
                <ListSkeleton rows={3} withCheckbox={false} />
            ) : (
                <CurrentPlanPanel
                    info={info}
                    pending={pending}
                    verifying={verifying}
                    onCheckout={() => void checkout()}
                    onDowngrade={() => setConfirmDowngrade(true)}
                    onKeepPro={() => void keepPro()}
                />
            )}

            {info?.billing_enabled ? (
                <InvoicePanel
                    loading={invoicesLoading}
                    invoices={invoices}
                    meta={invoiceMeta}
                    onPageChange={setInvoicePage}
                    onPerPageChange={(perPage) => {
                        setInvoicePerPage(perPage);
                        setInvoicePage(1);
                    }}
                />
            ) : null}

            <ConfirmDelete
                open={confirmDowngrade}
                onOpenChange={setConfirmDowngrade}
                title={t('console.billing.downgrade_confirm_title')}
                description={t('console.billing.downgrade_confirm_description', {
                    when: periodEnd ? formatWhen(periodEnd) : t('common.em_dash'),
                })}
                confirmLabel={t('console.billing.downgrade_free')}
                confirmWord="downgrade"
                onConfirm={() => scheduleDowngrade()}
            />
        </section>
    );
}
