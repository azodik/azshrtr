import { QrCode } from 'lucide-react';
import type { FormEvent } from 'react';
import { Link as RouterLink } from 'react-router';
import { EmptyState } from '@/components/EmptyState';
import { useI18n } from '@/i18n/useI18n';
import type { LinkRow, QrMode, QrResult } from './types';

export function QrGenerator({
    orgId,
    links,
    mode,
    onModeChange,
    linkId,
    onLinkIdChange,
    content,
    onContentChange,
    size,
    onSizeChange,
    pending,
    result,
    copied,
    onGenerate,
    onDownloadSvg,
    onCopy,
}: {
    orgId: string;
    links: LinkRow[] | null;
    mode: QrMode;
    onModeChange: (mode: QrMode) => void;
    linkId: string;
    onLinkIdChange: (id: string) => void;
    content: string;
    onContentChange: (value: string) => void;
    size: number;
    onSizeChange: (size: number) => void;
    pending: boolean;
    result: QrResult | null;
    copied: boolean;
    onGenerate: (event: FormEvent) => void;
    onDownloadSvg: (id: string) => void;
    onCopy: () => void;
}) {
    const { t } = useI18n();

    return (
        <>
            <div className="flex flex-wrap gap-2">
                <button
                    type="button"
                    onClick={() => onModeChange('link')}
                    className={`rounded-md px-3 py-1.5 text-sm font-semibold ${
                        mode === 'link'
                            ? 'bg-teal text-paper-elevated'
                            : 'border border-mist text-ink-soft hover:text-ink'
                    }`}
                >
                    {t('console.qr.mode_short_link')}
                </button>
                <button
                    type="button"
                    onClick={() => onModeChange('url')}
                    className={`rounded-md px-3 py-1.5 text-sm font-semibold ${
                        mode === 'url'
                            ? 'bg-teal text-paper-elevated'
                            : 'border border-mist text-ink-soft hover:text-ink'
                    }`}
                >
                    {t('console.qr.mode_custom_url')}
                </button>
            </div>

            {mode === 'link' && links !== null && links.length === 0 ? (
                <EmptyState
                    icon={QrCode}
                    title={t('console.qr.empty_links_title')}
                    description={t('console.qr.empty_links_description')}
                    action={
                        <div className="flex flex-wrap gap-2">
                            <RouterLink
                                to={`/${orgId}/links`}
                                className="inline-flex items-center justify-center rounded-[var(--radius-control)] bg-teal px-4 py-2 text-sm font-semibold text-paper-elevated hover:bg-teal-bright"
                            >
                                {t('console.qr.go_to_links')}
                            </RouterLink>
                            <button
                                type="button"
                                onClick={() => onModeChange('url')}
                                className="inline-flex rounded-md border border-mist px-4 py-2.5 text-sm font-semibold"
                            >
                                {t('console.qr.use_custom_url')}
                            </button>
                        </div>
                    }
                />
            ) : (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(280px,360px)]">
                    <form onSubmit={onGenerate} className="space-y-4 console-panel p-5">
                        {mode === 'link' ? (
                            <label className="block text-sm font-medium">
                                {t('console.qr.short_link_label')}
                                <select
                                    required
                                    value={linkId}
                                    onChange={(e) => onLinkIdChange(e.target.value)}
                                    className="mt-1 w-full rounded-[var(--radius-control)] border border-mist bg-paper-elevated px-3 py-2 text-sm outline-none focus:border-teal focus:ring-2 focus:ring-teal/25"
                                >
                                    <option value="">{t('console.qr.select_link')}</option>
                                    {(links ?? []).map((link) => (
                                        <option key={link.id} value={link.id}>
                                            /{link.code}
                                            {link.title ? ` — ${link.title}` : ''} —{' '}
                                            {link.destination_url}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        ) : (
                            <label className="block text-sm font-medium">
                                {t('console.qr.url_or_text')}
                                <input
                                    required
                                    value={content}
                                    onChange={(e) => onContentChange(e.target.value)}
                                    placeholder={t('console.qr.url_placeholder')}
                                    className="mt-1 w-full rounded-[var(--radius-control)] border border-mist bg-paper-elevated px-3 py-2 text-sm outline-none focus:border-teal focus:ring-2 focus:ring-teal/25"
                                />
                            </label>
                        )}

                        <label className="block text-sm font-medium">
                            {t('console.qr.size_label')}
                            <input
                                type="number"
                                min={64}
                                max={1024}
                                step={32}
                                value={size}
                                onChange={(e) => onSizeChange(Number(e.target.value))}
                                className="mt-1 w-full rounded-[var(--radius-control)] border border-mist bg-paper-elevated px-3 py-2 text-sm outline-none focus:border-teal focus:ring-2 focus:ring-teal/25"
                            />
                        </label>

                        <button
                            type="submit"
                            disabled={pending}
                            className="inline-flex w-full items-center justify-center rounded-[var(--radius-control)] bg-teal px-4 py-2 text-sm font-semibold text-paper-elevated hover:bg-teal-bright disabled:opacity-60 sm:w-auto"
                        >
                            {pending ? t('console.qr.generating') : t('console.qr.generate')}
                        </button>
                    </form>

                    <div className="console-panel p-5">
                        {result ? (
                            <div className="space-y-4">
                                <div className="mx-auto flex aspect-square max-w-[280px] items-center justify-center rounded-md bg-paper p-4">
                                    <img
                                        src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(result.svg)}`}
                                        alt={t('console.qr.preview_alt')}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        onClick={() => onDownloadSvg(result.qr.id)}
                                        className="rounded-md bg-teal px-3 py-2 text-sm font-semibold text-paper-elevated hover:bg-teal-bright"
                                    >
                                        {t('console.qr.download_svg')}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={onCopy}
                                        className="rounded-md border border-mist px-3 py-2 text-sm font-semibold text-ink hover:bg-fog"
                                    >
                                        {copied
                                            ? t('console.qr.copied')
                                            : t('console.qr.copy_content')}
                                    </button>
                                </div>
                                <p className="break-all text-xs text-ink-soft">
                                    {t('console.qr.meta', {
                                        size: result.qr.size,
                                        format: result.qr.format.toUpperCase(),
                                        content: result.qr.content,
                                    })}
                                </p>
                            </div>
                        ) : (
                            <EmptyState
                                className="border-0 bg-transparent px-0 py-6"
                                icon={QrCode}
                                title={t('console.qr.empty_title')}
                                description={t('console.qr.empty_description')}
                            />
                        )}
                    </div>
                </div>
            )}
        </>
    );
}
