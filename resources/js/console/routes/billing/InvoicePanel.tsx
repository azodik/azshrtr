import { FileText } from 'lucide-react';
import { EmptyState } from '@/components/EmptyState';
import { ListSkeleton } from '@/components/ListSkeleton';
import { Pagination } from '@/components/Pagination';
import { useI18n } from '@/i18n/useI18n';
import { formatWhen } from '@/lib/format';
import type { PaginationMeta } from '@/lib/pagination';
import { formatInvoiceAmount, type InvoiceRow } from './types';

export function InvoicePanel({
    loading,
    invoices,
    meta,
    onPageChange,
    onPerPageChange,
}: {
    loading: boolean;
    invoices: InvoiceRow[];
    meta: PaginationMeta;
    onPageChange: (page: number) => void;
    onPerPageChange: (perPage: number) => void;
}) {
    const { t } = useI18n();

    return (
        <div className="console-panel space-y-4 p-4 sm:p-5">
            <div>
                <h2 className="font-display text-lg font-semibold text-ink">
                    {t('console.billing.invoices_title')}
                </h2>
                <p className="mt-1 text-sm text-ink-soft">
                    {t('console.billing.invoices_description')}
                </p>
            </div>

            {loading ? <ListSkeleton rows={3} withCheckbox={false} /> : null}

            {!loading && invoices.length === 0 ? (
                <EmptyState
                    icon={FileText}
                    className="border-0 bg-transparent px-0 py-8"
                    title={t('console.billing.invoices_empty_title')}
                    description={t('console.billing.invoices_empty_description')}
                />
            ) : null}

            {!loading && invoices.length > 0 ? (
                <>
                    <ul className="divide-y divide-mist/60 rounded-[var(--radius-control)] border border-mist/70">
                        {invoices.map((invoice) => (
                            <li
                                key={invoice.id}
                                className="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0 space-y-0.5">
                                    <p className="truncate text-sm font-medium text-ink">
                                        {formatInvoiceAmount(invoice.amount, invoice.currency)}
                                    </p>
                                    <p className="text-xs text-ink-soft">
                                        {invoice.created_at
                                            ? formatWhen(invoice.created_at)
                                            : t('common.em_dash')}
                                        {invoice.status ? ` · ${invoice.status}` : null}
                                    </p>
                                </div>
                                {invoice.invoice_url ? (
                                    <a
                                        href={invoice.invoice_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-sm font-medium text-teal hover:underline"
                                    >
                                        {t('console.billing.invoice_view')}
                                    </a>
                                ) : (
                                    <span className="text-sm text-ink-soft">
                                        {t('common.em_dash')}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                    <Pagination
                        meta={meta}
                        onPageChange={onPageChange}
                        onPerPageChange={onPerPageChange}
                    />
                </>
            ) : null}
        </div>
    );
}
