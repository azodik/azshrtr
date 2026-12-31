import { Download, Eye, QrCode, Trash2, X } from 'lucide-react';
import { BulkActionBar } from '@/components/BulkActionBar';
import { SelectableCard } from '@/components/cards/SelectableCard';
import { EmptyState } from '@/components/EmptyState';
import { ListControls } from '@/components/ListControls';
import { ListSkeleton } from '@/components/ListSkeleton';
import { Pagination } from '@/components/Pagination';
import { RowActions } from '@/components/RowActions';
import { SelectAllHeader, SelectableListRow } from '@/components/SelectableListRow';
import { Button } from '@/components/ui/button';
import { ViewModeToggle } from '@/components/ViewModeToggle';
import { useViewMode } from '@/hooks/useViewMode';
import { useI18n } from '@/i18n/useI18n';
import { formatWhen } from '@/lib/format';
import type { PaginationMeta } from '@/lib/pagination';
import type { QrRow } from './types';

type ListState = {
    draft: Parameters<typeof ListControls>[0]['state'];
    applied: { q: string; from: string; to: string };
    patchDraft: (patch: Partial<ListState['draft']>) => void;
    applyFilters: () => void;
    clearFilters: () => void;
    setPage: (page: number) => void;
    setPerPage: (perPage: number) => void;
};

export function QrHistory({
    orgId,
    history,
    historyLoading,
    historyEmpty,
    historyNoResults,
    hasRows,
    meta,
    list,
    selection,
    onDeleteIds,
    onDownloadSvg,
}: {
    orgId: string;
    history: QrRow[] | null;
    historyLoading: boolean;
    historyEmpty: boolean;
    historyNoResults: boolean;
    hasRows: boolean;
    meta: PaginationMeta;
    list: ListState;
    selection: {
        selectedCount: number;
        selectedIds: string[];
        isSelected: (id: string) => boolean;
        toggle: (id: string) => void;
        clear: () => void;
        allSelected: boolean;
        someSelected: boolean;
        toggleAll: () => void;
    };
    onDeleteIds: (ids: string[]) => void;
    onDownloadSvg: (id: string) => void;
}) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('qr');

    return (
        <div className="space-y-4">
            <div>
                <h2 className="text-lg font-semibold text-ink">{t('console.qr.history_title')}</h2>
                <p className="text-sm text-ink-soft">{t('console.qr.history_description')}</p>
            </div>

            {history === null && historyLoading ? <ListSkeleton /> : null}

            {historyEmpty ? (
                <EmptyState
                    icon={QrCode}
                    title={t('console.qr.history_empty_title')}
                    description={t('console.qr.history_empty_description')}
                />
            ) : null}

            {!historyEmpty && history !== null ? (
                <>
                    <ListControls
                        state={list.draft}
                        onQueryChange={(q) => list.patchDraft({ q })}
                        onSortChange={(sort) => list.patchDraft({ sort })}
                        onDirectionChange={(direction) => list.patchDraft({ direction })}
                        onDateChange={(next) => list.patchDraft(next)}
                        onApply={list.applyFilters}
                        onClear={list.clearFilters}
                        searchPlaceholder={t('console.qr.history_search_placeholder')}
                        trailing={<ViewModeToggle mode={viewMode} onChange={setViewMode} />}
                        sortOptions={[
                            { value: 'created_at', label: t('common.sort.created_at') },
                            { value: 'size', label: t('common.sort.size') },
                            { value: 'content', label: t('common.sort.content') },
                            { value: 'format', label: t('common.sort.format') },
                        ]}
                    />

                    {historyLoading ? <ListSkeleton /> : null}

                    {!historyLoading && historyNoResults ? (
                        <EmptyState
                            icon={QrCode}
                            title={t('console.qr.history_no_results_title')}
                            description={t('console.qr.history_no_results_description')}
                            action={
                                <Button type="button" variant="outline" onClick={list.clearFilters}>
                                    <X className="h-4 w-4" aria-hidden="true" />
                                    {t('common.clear_filters')}
                                </Button>
                            }
                        />
                    ) : null}

                    <BulkActionBar
                        count={selection.selectedCount}
                        onClear={selection.clear}
                        onDelete={() => onDeleteIds(selection.selectedIds)}
                    />

                    {!historyLoading && hasRows && viewMode === 'grid' ? (
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            {history?.map((row) => (
                                <SelectableCard
                                    key={row.id}
                                    to={`/${orgId}/qr/${row.id}`}
                                    withCheckbox
                                    selected={selection.isSelected(row.id)}
                                    onToggleSelect={() => selection.toggle(row.id)}
                                    title={
                                        row.link
                                            ? t('console.qr.history_link', { code: row.link.code })
                                            : t('console.qr.history_custom')
                                    }
                                    subtitle={row.content}
                                    meta={
                                        <>
                                            <span>{row.size} px</span>
                                            <span>{row.format.toUpperCase()}</span>
                                            <span>
                                                {t('console.qr.history_created', {
                                                    when: formatWhen(row.created_at),
                                                })}
                                            </span>
                                        </>
                                    }
                                    actions={[
                                        {
                                            key: 'view',
                                            icon: Eye,
                                            label: t('common.view'),
                                            to: `/${orgId}/qr/${row.id}`,
                                        },
                                        {
                                            key: 'download',
                                            icon: Download,
                                            label: t('console.qr.history_download'),
                                            onSelect: () => onDownloadSvg(row.id),
                                        },
                                        {
                                            key: 'delete',
                                            icon: Trash2,
                                            label: t('common.delete'),
                                            destructive: true,
                                            onSelect: () => onDeleteIds([row.id]),
                                        },
                                    ]}
                                />
                            ))}
                        </div>
                    ) : null}

                    {!historyLoading && hasRows && viewMode === 'list' ? (
                        <>
                            <div className="overflow-hidden console-panel">
                                <SelectAllHeader
                                    allSelected={selection.allSelected}
                                    someSelected={selection.someSelected}
                                    onToggleAll={selection.toggleAll}
                                />
                                <ul className="divide-y divide-mist/60">
                                    {history.map((row) => (
                                        <SelectableListRow
                                            key={row.id}
                                            to={`/${orgId}/qr/${row.id}`}
                                            withCheckbox
                                            selected={selection.isSelected(row.id)}
                                            onToggleSelect={() => selection.toggle(row.id)}
                                            actions={
                                                <RowActions
                                                    actions={[
                                                        {
                                                            key: 'view',
                                                            icon: Eye,
                                                            label: t('common.view'),
                                                            to: `/${orgId}/qr/${row.id}`,
                                                        },
                                                        {
                                                            key: 'download',
                                                            icon: Download,
                                                            label: t('console.qr.history_download'),
                                                            onSelect: () => onDownloadSvg(row.id),
                                                        },
                                                        {
                                                            key: 'delete',
                                                            icon: Trash2,
                                                            label: t('common.delete'),
                                                            destructive: true,
                                                            onSelect: () => onDeleteIds([row.id]),
                                                        },
                                                    ]}
                                                />
                                            }
                                        >
                                            <div className="space-y-1">
                                                <p className="text-sm font-medium text-ink">
                                                    {row.link
                                                        ? t('console.qr.history_link', {
                                                              code: row.link.code,
                                                          })
                                                        : t('console.qr.history_custom')}
                                                </p>
                                                <p className="truncate text-sm text-ink-soft">
                                                    {row.content}
                                                </p>
                                                <p className="text-xs text-ink-soft/55">
                                                    {row.size} px · {row.format.toUpperCase()} ·{' '}
                                                    {t('console.qr.history_created', {
                                                        when: formatWhen(row.created_at),
                                                    })}
                                                </p>
                                            </div>
                                        </SelectableListRow>
                                    ))}
                                </ul>
                            </div>
                            <Pagination
                                meta={meta}
                                onPageChange={list.setPage}
                                onPerPageChange={list.setPerPage}
                            />
                        </>
                    ) : null}
                </>
            ) : null}
        </div>
    );
}
