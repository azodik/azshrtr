import { Ban, Copy, Send, Users } from 'lucide-react';
import { EmptyState } from '@/components/EmptyState';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useI18n } from '@/i18n/useI18n';
import { formatWhen } from '@/lib/format';
import { type InvitationRow, roleLabel } from './types';

export function InvitationsCard({
    invitations,
    canManage,
    resendingId,
    onResend,
    onCopy,
    onRevoke,
}: {
    invitations: InvitationRow[];
    canManage: boolean;
    resendingId: string | null;
    onResend: (invite: InvitationRow) => void;
    onCopy: (url: string) => void;
    onRevoke: (id: string) => void;
}) {
    const { t } = useI18n();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('console.members.pending_title')}</CardTitle>
                <CardDescription>{t('console.members.pending_description')}</CardDescription>
            </CardHeader>
            <CardContent>
                {invitations.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        className="border-0 bg-transparent px-0 py-6"
                        title={t('console.members.no_invites_title')}
                        description={t(
                            canManage
                                ? 'console.members.no_invites_can_manage'
                                : 'console.members.no_invites_cannot_manage',
                        )}
                    />
                ) : (
                    <ul className="space-y-3">
                        {invitations.map((invite) => (
                            <li
                                key={invite.id}
                                className="flex flex-col gap-2 rounded-md border border-mist/60 p-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p className="text-sm font-medium">{invite.email}</p>
                                    <p className="text-xs text-ink-soft">
                                        {t('console.members.invite_meta', {
                                            role: roleLabel(t, invite.role),
                                            when: invite.expires_at
                                                ? formatWhen(invite.expires_at)
                                                : t('common.em_dash'),
                                        })}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {canManage ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={resendingId === invite.id}
                                            onClick={() => onResend(invite)}
                                        >
                                            <Send className="h-4 w-4" aria-hidden="true" />
                                            {resendingId === invite.id
                                                ? t('console.members.resending')
                                                : t('console.members.resend')}
                                        </Button>
                                    ) : null}
                                    {canManage && invite.invite_url ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => {
                                                if (invite.invite_url) {
                                                    onCopy(invite.invite_url);
                                                }
                                            }}
                                        >
                                            <Copy className="h-4 w-4" aria-hidden="true" />
                                            {t('console.members.copy_link')}
                                        </Button>
                                    ) : null}
                                    {canManage ? (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => onRevoke(invite.id)}
                                        >
                                            <Ban className="h-4 w-4" aria-hidden="true" />
                                            {t('console.members.revoke')}
                                        </Button>
                                    ) : null}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
