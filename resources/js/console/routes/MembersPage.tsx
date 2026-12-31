import { Download, UserPlus } from 'lucide-react';
import { type FormEvent, useEffect, useMemo, useState } from 'react';
import { ConfirmDelete } from '@/components/ConfirmDelete';
import { ListControls } from '@/components/ListControls';
import { ListSkeleton } from '@/components/ListSkeleton';
import { PageHeader } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { useListState } from '@/hooks/useListState';
import { useSelection } from '@/hooks/useSelection';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiDelete, apiGet, apiPost } from '@/lib/api';
import { downloadFromApi } from '@/lib/download';
import { buildListQuery } from '@/lib/listQuery';
import { emptyPaginationMeta, metaFromPaginated, type PaginationMeta } from '@/lib/pagination';
import { toast } from '@/lib/toast';
import { useActiveOrg } from '@/workspace/useActiveOrg';
import { InvitationsCard } from './members/InvitationsCard';
import { InviteDialog } from './members/InviteDialog';
import { MembersCard } from './members/MembersCard';
import type { InvitationRow, MemberRow, MembersResponse } from './members/types';

export function MembersPage() {
    const { t } = useI18n();
    const org = useActiveOrg();
    const orgId = org?.id;
    const list = useListState('created_at', 'asc', 25);
    const [members, setMembers] = useState<MemberRow[] | null>(null);
    const [invitations, setInvitations] = useState<InvitationRow[]>([]);
    const [canManage, setCanManage] = useState(false);
    const [meta, setMeta] = useState<PaginationMeta>(emptyPaginationMeta());
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [inviteOpen, setInviteOpen] = useState(false);
    const [email, setEmail] = useState('');
    const [role, setRole] = useState('member');
    const [pending, setPending] = useState(false);
    const [inviteUrl, setInviteUrl] = useState<string | null>(null);
    const [deleteIds, setDeleteIds] = useState<string[] | null>(null);
    const [revokeInviteId, setRevokeInviteId] = useState<string | null>(null);
    const [resendingId, setResendingId] = useState<string | null>(null);
    const [downloading, setDownloading] = useState(false);
    const removableIds = useMemo(
        () => (canManage ? (members ?? []).filter((m) => m.role !== 'owner').map((m) => m.id) : []),
        [canManage, members],
    );
    const selection = useSelection(removableIds);

    useEffect(() => {
        if (!orgId) return;
        let cancelled = false;
        setLoading(true);
        void apiGet<MembersResponse>(
            `/api/v1/organizations/${orgId}/members${buildListQuery(list.applied)}`,
        )
            .then((res) => {
                if (cancelled) return;
                setMembers(res.data ?? []);
                setInvitations(res.invitations ?? []);
                setCanManage(res.can_manage);
                setMeta(metaFromPaginated(res));
                setError(null);
            })
            .catch((err: unknown) => {
                if (cancelled) return;
                const message =
                    err instanceof ApiError ? err.message : t('console.members.load_error');
                setError(message);
                toast.error(t('console.members.load_error'), { description: message });
            })
            .finally(() => {
                if (!cancelled) setLoading(false);
            });
        return () => {
            cancelled = true;
        };
    }, [orgId, t, list.applied, list.reloadToken]);

    if (!org || !orgId) return null;

    const onInvite = async (event: FormEvent) => {
        event.preventDefault();
        setPending(true);
        const inviteEmail = email.trim();
        try {
            const res = await apiPost<{ invitation: InvitationRow }>(
                `/api/v1/organizations/${orgId}/members/invite`,
                { email: inviteEmail, role },
            );
            setInviteUrl(res.invitation.invite_url ?? null);
            setEmail('');
            setRole('member');
            toast.success(t('console.members.invite_sent_title'), {
                description: t('console.members.invite_sent_description', { email: inviteEmail }),
            });
            list.refresh();
        } catch (err) {
            toast.error(t('console.members.invite_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.members.invite_error_description'),
            });
        } finally {
            setPending(false);
        }
    };

    const onResendInvite = async (invite: InvitationRow) => {
        if (!orgId) return;
        setResendingId(invite.id);
        try {
            await apiPost<{ invitation: InvitationRow }>(
                `/api/v1/organizations/${orgId}/members/invite`,
                { email: invite.email, role: invite.role },
            );
            toast.success(t('console.members.invite_resent_title'), {
                description: t('console.members.invite_resent_description', {
                    email: invite.email,
                }),
            });
            list.refresh();
        } catch (err) {
            const message =
                err instanceof ApiError ? err.message : t('console.members.resend_error');
            toast.error(t('console.members.resend_error'), { description: message });
        } finally {
            setResendingId(null);
        }
    };

    const onDownload = async (format: 'csv' | 'json') => {
        setDownloading(true);
        try {
            await downloadFromApi(
                `/api/v1/organizations/${orgId}/members/export${buildListQuery(
                    { ...list.applied, page: 1 },
                    { format },
                )}`,
                `members.${format}`,
            );
        } finally {
            setDownloading(false);
        }
    };

    const copy = async (url: string) => {
        try {
            await navigator.clipboard.writeText(url);
            toast.success(t('console.members.link_copied_title'), {
                description: t('console.members.link_copied_description'),
            });
        } catch {
            toast.error(t('console.members.link_copy_failed'), {
                description: t('console.members.link_copy_failed_description'),
            });
        }
    };

    const hasRows = members !== null && members.length > 0;
    const isEmpty =
        members !== null &&
        meta.total === 0 &&
        list.applied.q === '' &&
        list.applied.from === '' &&
        list.applied.to === '';
    const noResults = members !== null && members.length === 0 && !isEmpty;

    return (
        <section className="space-y-6">
            <PageHeader
                title={t('console.members.title')}
                description={t('console.members.description')}
                action={
                    <>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={downloading}
                            onClick={() => void onDownload('csv')}
                        >
                            <Download className="h-4 w-4" aria-hidden="true" />
                            {downloading ? t('common.downloading') : t('common.download_csv')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={downloading}
                            onClick={() => void onDownload('json')}
                        >
                            <Download className="h-4 w-4" aria-hidden="true" />
                            {t('common.download_json')}
                        </Button>
                        {canManage ? (
                            <Button type="button" onClick={() => setInviteOpen(true)}>
                                <UserPlus className="h-4 w-4" aria-hidden="true" />
                                {t('console.members.invite')}
                            </Button>
                        ) : null}
                    </>
                }
            />

            {error ? (
                <p className="text-sm text-danger" role="alert">
                    {error}
                </p>
            ) : null}

            {members === null && loading ? <ListSkeleton /> : null}

            {members !== null ? (
                <>
                    <ListControls
                        state={list.draft}
                        onQueryChange={(q) => list.patchDraft({ q })}
                        onSortChange={(sort) => list.patchDraft({ sort })}
                        onDirectionChange={(direction) => list.patchDraft({ direction })}
                        onDateChange={(next) => list.patchDraft(next)}
                        onApply={list.applyFilters}
                        onClear={list.clearFilters}
                        searchPlaceholder={t('common.search')}
                        sortOptions={[
                            { value: 'created_at', label: t('common.sort.created_at') },
                            { value: 'joined_at', label: t('common.sort.joined_at') },
                            { value: 'role', label: t('common.sort.role') },
                            { value: 'status', label: t('common.sort.status') },
                        ]}
                    />

                    <MembersCard
                        orgId={orgId}
                        members={members}
                        canManage={canManage}
                        loading={loading}
                        hasRows={hasRows}
                        isEmpty={isEmpty}
                        noResults={noResults}
                        meta={meta}
                        selection={selection}
                        onDeleteIds={setDeleteIds}
                        onPageChange={list.setPage}
                        onPerPageChange={list.setPerPage}
                        onClearFilters={list.clearFilters}
                    />

                    <InvitationsCard
                        invitations={invitations}
                        canManage={canManage}
                        resendingId={resendingId}
                        onResend={(invite) => void onResendInvite(invite)}
                        onCopy={(url) => void copy(url)}
                        onRevoke={setRevokeInviteId}
                    />
                </>
            ) : null}

            <InviteDialog
                open={inviteOpen}
                onOpenChange={(open) => {
                    setInviteOpen(open);
                    if (!open) {
                        setInviteUrl(null);
                    }
                }}
                email={email}
                onEmailChange={setEmail}
                role={role}
                onRoleChange={setRole}
                pending={pending}
                inviteUrl={inviteUrl}
                onSubmit={(e: FormEvent) => void onInvite(e)}
                onCopy={(url) => void copy(url)}
            />

            <ConfirmDelete
                open={deleteIds !== null}
                onOpenChange={(open) => {
                    if (!open) setDeleteIds(null);
                }}
                count={deleteIds?.length}
                description={t('console.members.remove_confirm')}
                confirmLabel={t('console.members.remove')}
                onConfirm={async () => {
                    if (!deleteIds?.length || !orgId) return;
                    try {
                        if (deleteIds.length === 1) {
                            await apiDelete(
                                `/api/v1/organizations/${orgId}/members/${deleteIds[0]}`,
                            );
                        } else {
                            await apiPost(`/api/v1/organizations/${orgId}/members/bulk-delete`, {
                                ids: deleteIds,
                            });
                        }
                        toast.success(t('console.members.remove_success_title'), {
                            description: t('console.members.remove_success_description'),
                        });
                        selection.clear();
                        list.refresh();
                    } catch (err) {
                        const message =
                            err instanceof ApiError
                                ? err.message
                                : t('console.members.remove_error');
                        toast.error(t('console.members.remove_error'), {
                            description: message,
                        });
                        throw err;
                    }
                }}
            />

            <ConfirmDelete
                open={revokeInviteId !== null}
                onOpenChange={(open) => {
                    if (!open) setRevokeInviteId(null);
                }}
                confirmLabel={t('console.members.revoke')}
                onConfirm={async () => {
                    if (!revokeInviteId) return;
                    try {
                        await apiDelete(
                            `/api/v1/organizations/${orgId}/invitations/${revokeInviteId}`,
                        );
                        toast.success(t('console.members.revoke_success_title'), {
                            description: t('console.members.revoke_success_description'),
                        });
                        list.refresh();
                    } catch (err) {
                        const message =
                            err instanceof ApiError
                                ? err.message
                                : t('console.members.revoke_error');
                        toast.error(t('console.members.revoke_error'), {
                            description: message,
                        });
                        throw err;
                    }
                }}
            />
        </section>
    );
}
