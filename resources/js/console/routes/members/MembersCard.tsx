import { Eye, Trash2, Users, X } from 'lucide-react';
import { BulkActionBar } from '@/components/BulkActionBar';
import { SelectableCard } from '@/components/cards/SelectableCard';
import { EmptyState } from '@/components/EmptyState';
import { ListSkeleton } from '@/components/ListSkeleton';
import { Pagination } from '@/components/Pagination';
import { RowActions } from '@/components/RowActions';
import { SelectAllHeader, SelectableListRow } from '@/components/SelectableListRow';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ViewModeToggle } from '@/components/ViewModeToggle';
import { useViewMode } from '@/hooks/useViewMode';
import { useI18n } from '@/i18n/useI18n';
import type { PaginationMeta } from '@/lib/pagination';
import { type MemberRow, roleLabel } from './types';

export function MembersCard({
    orgId,
    members,
    canManage,
    loading,
    hasRows,
    isEmpty,
    noResults,
    meta,
    selection,
    onDeleteIds,
    onPageChange,
    onPerPageChange,
    onClearFilters,
}: {
    orgId: string;
    members: MemberRow[];
    canManage: boolean;
    loading: boolean;
    hasRows: boolean;
    isEmpty: boolean;
    noResults: boolean;
    meta: PaginationMeta;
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
    onPageChange: (page: number) => void;
    onPerPageChange: (perPage: number) => void;
    onClearFilters: () => void;
}) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('members');

    return (
        <Card>
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div>
                    <CardTitle>{t('console.members.team')}</CardTitle>
                    <CardDescription>
                        {t(
                            meta.total === 1
                                ? 'console.members.count_one'
                                : 'console.members.count_other',
                            { count: meta.total },
                        )}
                    </CardDescription>
                </div>
                <ViewModeToggle mode={viewMode} onChange={setViewMode} />
            </CardHeader>
            <CardContent className="space-y-3">
                {loading ? <ListSkeleton /> : null}

                {!loading && noResults ? (
                    <EmptyState
                        icon={Users}
                        className="border-0 bg-transparent px-0 py-6"
                        title={t('console.members.no_results_title')}
                        description={t('console.members.no_results_description')}
                        action={
                            <Button type="button" variant="outline" onClick={onClearFilters}>
                                <X className="h-4 w-4" aria-hidden="true" />
                                {t('common.clear_filters')}
                            </Button>
                        }
                    />
                ) : null}

                {!loading && isEmpty ? (
                    <EmptyState
                        icon={Users}
                        className="border-0 bg-transparent px-0 py-6"
                        title={t('console.members.empty_title')}
                        description={t('console.members.empty_description')}
                    />
                ) : null}

                {canManage ? (
                    <BulkActionBar
                        count={selection.selectedCount}
                        onClear={selection.clear}
                        onDelete={() => onDeleteIds(selection.selectedIds)}
                    />
                ) : null}

                {!loading && hasRows && viewMode === 'grid' ? (
                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {members.map((member) => (
                            <SelectableCard
                                key={member.id}
                                to={`/${orgId}/members/${member.id}`}
                                withCheckbox={canManage}
                                selected={selection.isSelected(member.id)}
                                onToggleSelect={() => selection.toggle(member.id)}
                                title={member.user?.name ?? t('common.unknown')}
                                subtitle={member.user?.email}
                                badge={
                                    <Badge variant="secondary">{roleLabel(t, member.role)}</Badge>
                                }
                                actions={[
                                    {
                                        key: 'view',
                                        icon: Eye,
                                        label: t('common.view'),
                                        to: `/${orgId}/members/${member.id}`,
                                    },
                                    ...(canManage && member.role !== 'owner'
                                        ? [
                                              {
                                                  key: 'remove',
                                                  icon: Trash2,
                                                  label: t('console.members.remove'),
                                                  destructive: true,
                                                  onSelect: () => onDeleteIds([member.id]),
                                              },
                                          ]
                                        : []),
                                ]}
                            />
                        ))}
                    </div>
                ) : null}

                {!loading && hasRows && viewMode === 'list' ? (
                    <div className="-mx-1 overflow-hidden rounded-[var(--radius-control)]">
                        {canManage ? (
                            <SelectAllHeader
                                allSelected={selection.allSelected}
                                someSelected={selection.someSelected}
                                onToggleAll={selection.toggleAll}
                                className="border-mist/60"
                            />
                        ) : null}
                        <ul className="divide-y divide-mist/60">
                            {members.map((member) => (
                                <SelectableListRow
                                    key={member.id}
                                    to={`/${orgId}/members/${member.id}`}
                                    withCheckbox={canManage}
                                    checkboxDisabled={member.role === 'owner'}
                                    selected={selection.isSelected(member.id)}
                                    onToggleSelect={() => selection.toggle(member.id)}
                                    className="px-2 py-3"
                                    actions={
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="secondary">
                                                {roleLabel(t, member.role)}
                                            </Badge>
                                            <RowActions
                                                actions={[
                                                    {
                                                        key: 'view',
                                                        icon: Eye,
                                                        label: t('common.view'),
                                                        to: `/${orgId}/members/${member.id}`,
                                                    },
                                                    ...(canManage && member.role !== 'owner'
                                                        ? [
                                                              {
                                                                  key: 'remove',
                                                                  icon: Trash2,
                                                                  label: t(
                                                                      'console.members.remove',
                                                                  ),
                                                                  destructive: true,
                                                                  onSelect: () =>
                                                                      onDeleteIds([member.id]),
                                                              },
                                                          ]
                                                        : []),
                                                ]}
                                            />
                                        </div>
                                    }
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {member.user?.name ?? t('common.unknown')}
                                        </p>
                                        <p className="truncate text-xs text-ink-soft">
                                            {member.user?.email}
                                        </p>
                                    </div>
                                </SelectableListRow>
                            ))}
                        </ul>
                    </div>
                ) : null}

                {!loading && hasRows ? (
                    <Pagination
                        meta={meta}
                        onPageChange={onPageChange}
                        onPerPageChange={onPerPageChange}
                    />
                ) : null}
            </CardContent>
        </Card>
    );
}
