import { Download } from 'lucide-react';
import { type FormEvent, useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router';
import { ConfirmDelete } from '@/components/ConfirmDelete';
import { PageHeader } from '@/components/PageHeader';
import { Button } from '@/components/ui/button';
import { useListState } from '@/hooks/useListState';
import { useSelection } from '@/hooks/useSelection';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiDelete, apiGet, apiPost } from '@/lib/api';
import { downloadFromApi } from '@/lib/download';
import { absoluteShortUrl, copyText } from '@/lib/format';
import { buildListQuery } from '@/lib/listQuery';
import {
    emptyPaginationMeta,
    metaFromPaginated,
    type Paginated,
    type PaginationMeta,
} from '@/lib/pagination';
import { toast } from '@/lib/toast';
import { useActiveOrg } from '@/workspace/useActiveOrg';
import { QrGenerator } from './qr/QrGenerator';
import { QrHistory } from './qr/QrHistory';
import type { LinkRow, QrMode, QrResult, QrRow } from './qr/types';

export function QrPage() {
    const { t } = useI18n();
    const org = useActiveOrg();
    const orgId = org?.id;
    const [searchParams, setSearchParams] = useSearchParams();
    const [links, setLinks] = useState<LinkRow[] | null>(null);
    const [mode, setMode] = useState<QrMode>('link');
    const [linkId, setLinkId] = useState(searchParams.get('link') ?? '');
    const [content, setContent] = useState('');
    const [size, setSize] = useState(256);
    const [result, setResult] = useState<QrResult | null>(null);
    const [pending, setPending] = useState(false);
    const [copied, setCopied] = useState(false);

    const list = useListState('created_at', 'desc', 25);
    const [history, setHistory] = useState<QrRow[] | null>(null);
    const [meta, setMeta] = useState<PaginationMeta>(emptyPaginationMeta());
    const [historyLoading, setHistoryLoading] = useState(true);
    const [deleteIds, setDeleteIds] = useState<string[] | null>(null);
    const [downloading, setDownloading] = useState(false);
    const rowIds = useMemo(() => (history ?? []).map((row) => row.id), [history]);
    const selection = useSelection(rowIds);

    useEffect(() => {
        if (!orgId) {
            return;
        }
        void apiGet<Paginated<LinkRow>>(
            `/api/v1/organizations/${orgId}/links${buildListQuery({
                page: 1,
                perPage: 100,
                q: '',
                sort: 'created_at',
                direction: 'desc',
                from: '',
                to: '',
            })}`,
        ).then((data) => {
            setLinks(data.data ?? []);
        });
    }, [orgId]);

    useEffect(() => {
        if (!orgId) {
            return;
        }
        let cancelled = false;
        setHistoryLoading(true);
        void apiGet<Paginated<QrRow>>(
            `/api/v1/organizations/${orgId}/qr${buildListQuery(list.applied)}`,
        )
            .then((data) => {
                if (cancelled) return;
                setHistory(data.data ?? []);
                setMeta(metaFromPaginated(data));
            })
            .finally(() => {
                if (!cancelled) setHistoryLoading(false);
            });
        return () => {
            cancelled = true;
        };
    }, [orgId, list.applied, list.reloadToken]);

    useEffect(() => {
        const fromQuery = searchParams.get('link');
        if (fromQuery) {
            setMode('link');
            setLinkId(fromQuery);
        }
    }, [searchParams]);

    const selected = useMemo(
        () => links?.find((link) => link.id === linkId) ?? null,
        [links, linkId],
    );

    if (!org || !orgId) {
        return null;
    }

    const onGenerate = async (event: FormEvent) => {
        event.preventDefault();
        setPending(true);
        setResult(null);
        try {
            const payload =
                mode === 'link' ? { link_id: linkId, size } : { content: content.trim(), size };
            if (mode === 'link' && !linkId) {
                toast.error(t('console.qr.choose_link_error'), {
                    description: t('console.qr.choose_link_error_description'),
                });
                setPending(false);
                return;
            }
            if (mode === 'url' && content.trim() === '') {
                toast.error(t('console.qr.enter_content_error'), {
                    description: t('console.qr.enter_content_error_description'),
                });
                setPending(false);
                return;
            }
            const data = await apiPost<QrResult>(`/api/v1/organizations/${orgId}/qr`, payload);
            setResult(data);
            if (mode === 'link') {
                setSearchParams({ link: linkId }, { replace: true });
            }
            list.setPage(1);
            list.refresh();
            toast.success(t('console.qr.generate_success_title'), {
                description: t('console.qr.generate_success_description'),
            });
        } catch (err) {
            toast.error(t('console.qr.generate_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.qr.generate_error_description'),
            });
        } finally {
            setPending(false);
        }
    };

    const downloadSvg = async (qrId: string) => {
        await downloadFromApi(
            `/api/v1/organizations/${orgId}/qr/${qrId}/download`,
            `qr-${qrId}.svg`,
        );
    };

    const onDownloadList = async (format: 'csv' | 'json') => {
        setDownloading(true);
        try {
            await downloadFromApi(
                `/api/v1/organizations/${orgId}/qr/export${buildListQuery(
                    { ...list.applied, page: 1 },
                    { format },
                )}`,
                `qr.${format}`,
            );
        } finally {
            setDownloading(false);
        }
    };

    const onCopy = async () => {
        const value =
            mode === 'link' && selected
                ? (selected.short_url ?? absoluteShortUrl(selected.code))
                : (result?.qr.content ?? content.trim());
        if (!value) {
            return;
        }
        const ok = await copyText(value);
        if (ok) {
            setCopied(true);
            toast.success(t('common.copied'), { description: t('common.copied_description') });
            window.setTimeout(() => setCopied(false), 1600);
        } else {
            toast.error(t('common.copy_failed'), {
                description: t('common.copy_failed_description'),
            });
        }
    };

    const hasRows = history !== null && history.length > 0;
    const historyEmpty =
        history !== null &&
        meta.total === 0 &&
        list.applied.q === '' &&
        list.applied.from === '' &&
        list.applied.to === '';
    const historyNoResults = history !== null && history.length === 0 && !historyEmpty;

    return (
        <section className="space-y-8">
            <PageHeader
                title={t('console.qr.title')}
                description={t('console.qr.description')}
                action={
                    <>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={downloading}
                            onClick={() => void onDownloadList('csv')}
                        >
                            <Download className="h-4 w-4" aria-hidden="true" />
                            {downloading ? t('common.downloading') : t('common.download_csv')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={downloading}
                            onClick={() => void onDownloadList('json')}
                        >
                            <Download className="h-4 w-4" aria-hidden="true" />
                            {t('common.download_json')}
                        </Button>
                    </>
                }
            />

            <QrGenerator
                orgId={orgId}
                links={links}
                mode={mode}
                onModeChange={(next) => {
                    setMode(next);
                    setResult(null);
                }}
                linkId={linkId}
                onLinkIdChange={(id) => {
                    setLinkId(id);
                    setResult(null);
                }}
                content={content}
                onContentChange={setContent}
                size={size}
                onSizeChange={setSize}
                pending={pending}
                result={result}
                copied={copied}
                onGenerate={onGenerate}
                onDownloadSvg={(id) => void downloadSvg(id)}
                onCopy={() => void onCopy()}
            />

            <QrHistory
                orgId={orgId}
                history={history}
                historyLoading={historyLoading}
                historyEmpty={historyEmpty}
                historyNoResults={historyNoResults}
                hasRows={hasRows}
                meta={meta}
                list={list}
                selection={selection}
                onDeleteIds={setDeleteIds}
                onDownloadSvg={(id) => void downloadSvg(id)}
            />

            <ConfirmDelete
                open={deleteIds !== null}
                onOpenChange={(open) => {
                    if (!open) setDeleteIds(null);
                }}
                count={deleteIds?.length}
                onConfirm={async () => {
                    if (!deleteIds?.length) return;
                    try {
                        if (deleteIds.length === 1) {
                            await apiDelete(`/api/v1/organizations/${orgId}/qr/${deleteIds[0]}`);
                        } else {
                            await apiPost(`/api/v1/organizations/${orgId}/qr/bulk-delete`, {
                                ids: deleteIds,
                            });
                        }
                        if (result && deleteIds.includes(result.qr.id)) {
                            setResult(null);
                        }
                        toast.success(t('console.qr.delete_success_title'), {
                            description: t('console.qr.delete_success_description'),
                        });
                        selection.clear();
                        list.refresh();
                    } catch (err) {
                        toast.error(t('console.qr.delete_error'), {
                            description:
                                err instanceof ApiError
                                    ? err.message
                                    : t('console.qr.delete_error_description'),
                        });
                        throw err;
                    }
                }}
            />
        </section>
    );
}
