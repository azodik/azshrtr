import { Copy, Download, ShieldCheck } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { useAuth } from '@/auth/AuthContext';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiGet, apiPost } from '@/lib/api';
import { toast } from '@/lib/toast';

type MfaStatus = {
    mfa_enabled: boolean;
    recovery_codes_remaining: number;
};

export function MfaPanel() {
    const { t } = useI18n();
    const { refresh } = useAuth();
    const [mfa, setMfa] = useState<MfaStatus | null>(null);
    const [setupSecret, setSetupSecret] = useState<string | null>(null);
    const [setupSvg, setSetupSvg] = useState<string | null>(null);
    const [mfaCode, setMfaCode] = useState('');
    const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
    const [mfaSetupPending, setMfaSetupPending] = useState(false);
    const [mfaConfirmPending, setMfaConfirmPending] = useState(false);
    const [mfaDisablePending, setMfaDisablePending] = useState(false);
    const [codesCopied, setCodesCopied] = useState(false);

    useEffect(() => {
        void apiGet<MfaStatus>('/api/v1/auth/mfa').then(setMfa);
    }, []);

    const beginMfa = async () => {
        setMfaSetupPending(true);
        try {
            const data = await apiPost<{ secret: string; qr_svg: string }>(
                '/api/v1/auth/mfa/setup',
            );
            setSetupSecret(data.secret);
            setSetupSvg(data.qr_svg);
            setRecoveryCodes(null);
        } catch (err) {
            toast.error(t('console.settings.mfa.setup_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.mfa.setup_error_description'),
            });
        } finally {
            setMfaSetupPending(false);
        }
    };

    const confirmMfa = async (event: FormEvent) => {
        event.preventDefault();
        setMfaConfirmPending(true);
        try {
            const data = await apiPost<{ recovery_codes: string[] }>('/api/v1/auth/mfa/confirm', {
                code: mfaCode,
            });
            setRecoveryCodes(data.recovery_codes);
            setSetupSecret(null);
            setSetupSvg(null);
            setMfaCode('');
            setCodesCopied(false);
            setMfa(await apiGet<MfaStatus>('/api/v1/auth/mfa'));
            void refresh();
            toast.success(t('console.settings.mfa.enabled_message'), {
                description: t('console.settings.mfa.enabled_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.mfa.confirm_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.mfa.confirm_error_description'),
            });
        } finally {
            setMfaConfirmPending(false);
        }
    };

    const disableMfa = async (event: FormEvent) => {
        event.preventDefault();
        setMfaDisablePending(true);
        try {
            await apiPost('/api/v1/auth/mfa/disable', { code: mfaCode });
            setMfaCode('');
            setRecoveryCodes(null);
            setMfa(await apiGet<MfaStatus>('/api/v1/auth/mfa'));
            void refresh();
            toast.success(t('console.settings.mfa.disabled_message'), {
                description: t('console.settings.mfa.disabled_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.mfa.disable_error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.mfa.disable_error_description'),
            });
        } finally {
            setMfaDisablePending(false);
        }
    };

    const downloadRecoveryCodes = () => {
        if (!recoveryCodes?.length) return;
        const body = [
            t('console.settings.mfa.recovery_codes'),
            '',
            ...recoveryCodes,
            '',
            t('console.settings.mfa.codes_file_footer', { app: 'Azshrtr' }),
        ].join('\n');
        const blob = new Blob([body], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'azshrtr-recovery-codes.txt';
        anchor.click();
        URL.revokeObjectURL(url);
    };

    const copyRecoveryCodes = async () => {
        if (!recoveryCodes?.length) return;
        try {
            await navigator.clipboard.writeText(recoveryCodes.join('\n'));
            setCodesCopied(true);
            toast.success(t('common.copied'), { description: t('common.copied_description') });
        } catch {
            setCodesCopied(false);
            toast.error(t('common.copy_failed'), {
                description: t('common.copy_failed_description'),
            });
        }
    };

    return (
        <div className="space-y-3 console-panel p-5">
            <h2 className="font-display text-lg font-semibold">
                {t('console.settings.mfa.title')}
            </h2>
            <p className="text-sm text-ink-soft">
                {mfa?.mfa_enabled
                    ? t('console.settings.mfa.enabled', {
                          count: mfa.recovery_codes_remaining,
                      })
                    : t('console.settings.mfa.disabled_hint')}
            </p>
            {!mfa?.mfa_enabled && !setupSecret ? (
                <Button type="button" loading={mfaSetupPending} onClick={() => void beginMfa()}>
                    <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                    {mfaSetupPending
                        ? t('console.settings.mfa.setup_pending')
                        : t('console.settings.mfa.setup')}
                </Button>
            ) : null}

            {setupSecret && setupSvg ? (
                <form onSubmit={confirmMfa} className="space-y-3">
                    <img
                        src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(setupSvg)}`}
                        alt={t('console.settings.mfa.qr_alt')}
                        className="h-48 w-48 rounded-md bg-paper p-2"
                    />
                    <p className="break-all font-mono text-xs text-ink-soft">{setupSecret}</p>
                    <input
                        required
                        value={mfaCode}
                        onChange={(e) => setMfaCode(e.target.value)}
                        placeholder={t('console.settings.mfa.code_placeholder')}
                        disabled={mfaConfirmPending}
                        className="w-full max-w-xs rounded-md border border-mist bg-paper px-3 py-2 disabled:opacity-60"
                    />
                    <Button type="submit" loading={mfaConfirmPending}>
                        <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                        {mfaConfirmPending
                            ? t('console.settings.mfa.confirm_pending')
                            : t('console.settings.mfa.confirm')}
                    </Button>
                </form>
            ) : null}

            {mfa?.mfa_enabled ? (
                <form onSubmit={disableMfa} className="space-y-2">
                    <p className="text-xs text-ink-soft">
                        {t('console.settings.mfa.disable_hint')}
                    </p>
                    <div className="flex flex-wrap items-end gap-2">
                        <input
                            required
                            value={mfaCode}
                            onChange={(e) => setMfaCode(e.target.value)}
                            placeholder={t('console.settings.mfa.disable_placeholder')}
                            disabled={mfaDisablePending}
                            autoComplete="one-time-code"
                            className="min-w-[16rem] flex-1 rounded-md border border-mist bg-paper px-3 py-2 disabled:opacity-60 sm:max-w-sm"
                        />
                        <Button type="submit" variant="danger" loading={mfaDisablePending}>
                            <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                            {mfaDisablePending
                                ? t('console.settings.mfa.disable_pending')
                                : t('console.settings.mfa.disable')}
                        </Button>
                    </div>
                </form>
            ) : null}

            {recoveryCodes ? (
                <div className="rounded-md border border-teal/30 bg-teal/5 p-3">
                    <p className="mb-1 text-sm font-medium">
                        {t('console.settings.mfa.recovery_codes')}
                    </p>
                    <p className="mb-3 text-xs text-ink-soft">
                        {t('console.settings.mfa.codes_hint')}
                    </p>
                    <ul className="mb-3 grid gap-1 font-mono text-sm sm:grid-cols-2">
                        {recoveryCodes.map((code) => (
                            <li key={code}>{code}</li>
                        ))}
                    </ul>
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="secondary" onClick={downloadRecoveryCodes}>
                            <Download className="h-4 w-4" aria-hidden="true" />
                            {t('console.settings.mfa.download_codes')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => void copyRecoveryCodes()}
                        >
                            <Copy className="h-4 w-4" aria-hidden="true" />
                            {codesCopied
                                ? t('common.copied')
                                : t('console.settings.mfa.copy_codes')}
                        </Button>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
