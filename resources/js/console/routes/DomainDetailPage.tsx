import { ArrowLeft, Check, Copy, Globe, ShieldCheck, Trash2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router';
import { ConfirmDelete } from '@/components/ConfirmDelete';
import { DetailSkeleton } from '@/components/DetailSkeleton';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiDelete, apiGet, apiPost } from '@/lib/api';
import { copyText, formatWhen } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useActiveOrg } from '@/workspace/useActiveOrg';

type DnsRecord = { type: string; name: string; value: string };

type DomainDetail = {
    id: string;
    hostname: string;
    status: string;
    verified_at: string | null;
    created_at: string;
    dns_records?: DnsRecord[] | null;
};

export function DomainDetailPage() {
    const { t } = useI18n();
    const org = useActiveOrg();
    const orgId = org?.id;
    const { domainId } = useParams<{ domainId: string }>();
    const navigate = useNavigate();
    const [domain, setDomain] = useState<DomainDetail | null>(null);
    const [cnameTarget, setCnameTarget] = useState<string | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [verifying, setVerifying] = useState(false);
    const [copiedKey, setCopiedKey] = useState<string | null>(null);

    const load = useCallback(() => {
        if (!orgId || !domainId) return;
        void apiGet<{ domain: DomainDetail; cname_target?: string | null }>(
            `/api/v1/organizations/${orgId}/domains/${domainId}`,
        ).then((data) => {
            setDomain(data.domain);
            if (data.cname_target) setCnameTarget(data.cname_target);
        });
    }, [orgId, domainId]);

    useEffect(() => {
        load();
    }, [load]);

    if (!org || !orgId || !domainId) return null;
    if (!domain) {
        return <DetailSkeleton />;
    }

    const onVerify = () => {
        setVerifying(true);
        void apiPost(`/api/v1/organizations/${orgId}/domains/${domainId}/verify`)
            .then(() => {
                toast.success(t('console.domains.verify_success_title'), {
                    description: t('console.domains.verify_success_description'),
                });
                load();
            })
            .catch((err: unknown) =>
                toast.error(t('console.domains.verify_error'), {
                    description:
                        err instanceof ApiError
                            ? err.message
                            : t('console.domains.verify_error_description'),
                }),
            )
            .finally(() => setVerifying(false));
    };

    const onCopy = async (key: string, value: string) => {
        const ok = await copyText(value);
        if (ok) {
            setCopiedKey(key);
            toast.success(t('common.copied'), { description: t('common.copied_description') });
            window.setTimeout(
                () => setCopiedKey((current) => (current === key ? null : current)),
                1600,
            );
        } else {
            toast.error(t('common.copy_failed'), {
                description: t('common.copy_failed_description'),
            });
        }
    };

    const verified = domain.verified_at !== null;
    const records = domain.dns_records ?? [];

    return (
        <section className="space-y-6">
            <PageHeader
                title={domain.hostname}
                description={
                    verified
                        ? t('console.domains.ready_description')
                        : t('console.domains.awaiting_description')
                }
                action={
                    <>
                        <Button asChild variant="outline">
                            <Link to={`/${orgId}/domains`}>
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                {t('common.back')}
                            </Link>
                        </Button>
                        {!verified ? (
                            <Button type="button" loading={verifying} onClick={onVerify}>
                                <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                                {verifying ? t('common.verifying') : t('console.domains.verify')}
                            </Button>
                        ) : null}
                        <Button
                            type="button"
                            variant="danger"
                            onClick={() => setConfirmDelete(true)}
                        >
                            <Trash2 className="h-4 w-4" aria-hidden="true" />
                            {t('common.delete')}
                        </Button>
                    </>
                }
            />

            <div className="console-panel flex flex-wrap items-center gap-x-6 gap-y-2 p-5 text-sm">
                <span className="flex items-center gap-2">
                    <Globe className="h-4 w-4 text-ink-soft" aria-hidden="true" />
                    <Badge variant={verified ? 'default' : 'secondary'}>
                        {verified
                            ? t('console.domains.verified')
                            : t('console.domains.awaiting_dns')}
                    </Badge>
                </span>
                {verified ? (
                    <span className="text-ink-soft">
                        {t('console.domains.verified_on', {
                            when: formatWhen(domain.verified_at!),
                        })}
                    </span>
                ) : null}
                <span className="text-ink-soft">
                    {t('common.detail.created')} {formatWhen(domain.created_at)}
                </span>
            </div>

            {records.length === 0 ? (
                <EmptyState
                    icon={Globe}
                    title={t('console.domains.dns_empty_title')}
                    description={t('console.domains.dns_empty_description')}
                />
            ) : (
                <div className="space-y-3">
                    <div>
                        <h2 className="text-lg font-semibold text-ink">
                            {t('console.domains.dns_title')}
                        </h2>
                        <p className="text-sm text-ink-soft">
                            {cnameTarget
                                ? t('console.domains.dns_hint_target', { target: cnameTarget })
                                : t('console.domains.dns_hint')}
                        </p>
                    </div>
                    <div className="overflow-x-auto console-panel">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-mist/60 text-xs text-ink-soft">
                                <tr>
                                    <th className="px-3 py-2">{t('console.domains.col.type')}</th>
                                    <th className="px-3 py-2">{t('console.domains.col.name')}</th>
                                    <th className="px-3 py-2">{t('console.domains.col.value')}</th>
                                    <th className="px-3 py-2 text-right">
                                        <span className="sr-only">{t('common.actions')}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {records.map((record, index) => {
                                    const key = `${record.type}-${record.name}-${index}`;
                                    return (
                                        <tr key={key} className="border-t border-mist/50">
                                            <td className="px-3 py-2">
                                                <Badge variant="secondary">{record.type}</Badge>
                                            </td>
                                            <td className="px-3 py-2 font-mono text-xs">
                                                {record.name}
                                            </td>
                                            <td className="break-all px-3 py-2 font-mono text-xs">
                                                {record.value}
                                            </td>
                                            <td className="px-3 py-2 text-right">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={t('common.copy_to_clipboard')}
                                                    onClick={() => void onCopy(key, record.value)}
                                                >
                                                    {copiedKey === key ? (
                                                        <Check
                                                            className="h-4 w-4"
                                                            aria-hidden="true"
                                                        />
                                                    ) : (
                                                        <Copy
                                                            className="h-4 w-4"
                                                            aria-hidden="true"
                                                        />
                                                    )}
                                                </Button>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            <ConfirmDelete
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                onConfirm={async () => {
                    try {
                        await apiDelete(`/api/v1/organizations/${orgId}/domains/${domainId}`);
                        toast.success(t('console.domains.remove_success_title'), {
                            description: t('console.domains.remove_success_description'),
                        });
                        navigate(`/${orgId}/domains`);
                    } catch (err) {
                        toast.error(t('console.domains.remove_error'), {
                            description:
                                err instanceof ApiError
                                    ? err.message
                                    : t('console.domains.remove_error_description'),
                        });
                        throw err;
                    }
                }}
            />
        </section>
    );
}
