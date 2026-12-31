import { KeyRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDelete } from '@/components/ConfirmDelete';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiDelete, apiGet, apiPost } from '@/lib/api';
import { toast } from '@/lib/toast';
import { creationOptionsFromServer, credentialToJson, toPublicKeyCredential } from '@/lib/webauthn';

type PasskeyRow = {
    id: string;
    name: string | null;
    last_used_at: string | null;
    created_at: string;
};

export function PasskeysPanel() {
    const { t } = useI18n();
    const [passkeys, setPasskeys] = useState<PasskeyRow[]>([]);
    const [passkeyDeleteId, setPasskeyDeleteId] = useState<string | null>(null);
    const [passkeyPending, setPasskeyPending] = useState(false);
    const [passkeyName, setPasskeyName] = useState(() =>
        t('console.settings.passkeys.default_name'),
    );

    useEffect(() => {
        void apiGet<{ passkeys: PasskeyRow[] }>('/api/v1/auth/passkeys').then((d) =>
            setPasskeys(d.passkeys),
        );
    }, []);

    const registerPasskey = async () => {
        if (!window.PublicKeyCredential) {
            toast.error(t('console.settings.passkeys.unsupported'), {
                description: t('console.settings.passkeys.unsupported_description'),
            });
            return;
        }
        setPasskeyPending(true);
        try {
            const options = await apiPost<Parameters<typeof creationOptionsFromServer>[0]>(
                '/api/v1/auth/passkeys/register/options',
            );
            const credential = toPublicKeyCredential(
                await navigator.credentials.create(creationOptionsFromServer(options)),
            );
            if (!credential) {
                toast.error(t('console.settings.passkeys.cancelled'), {
                    description: t('console.settings.passkeys.cancelled_description'),
                });
                return;
            }
            await apiPost('/api/v1/auth/passkeys/register', {
                name: passkeyName,
                credential: credentialToJson(credential),
            });
            const list = await apiGet<{ passkeys: PasskeyRow[] }>('/api/v1/auth/passkeys');
            setPasskeys(list.passkeys);
            toast.success(t('console.settings.passkeys.added_title'), {
                description: t('console.settings.passkeys.added_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.passkeys.error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.passkeys.error_description'),
            });
        } finally {
            setPasskeyPending(false);
        }
    };

    return (
        <>
            <div className="space-y-3 console-panel p-5">
                <h2 className="font-display text-lg font-semibold">
                    {t('console.settings.passkeys.title')}
                </h2>
                <p className="text-sm text-ink-soft">
                    {t('console.settings.passkeys.description')}
                </p>
                <div className="flex flex-wrap gap-2">
                    <input
                        value={passkeyName}
                        onChange={(e) => setPasskeyName(e.target.value)}
                        disabled={passkeyPending}
                        className="rounded-md border border-mist bg-paper px-3 py-2 text-sm disabled:opacity-60"
                        placeholder={t('console.settings.passkeys.device_name_placeholder')}
                    />
                    <Button
                        type="button"
                        loading={passkeyPending}
                        onClick={() => void registerPasskey()}
                    >
                        <KeyRound className="h-4 w-4" aria-hidden="true" />
                        {passkeyPending
                            ? t('console.settings.passkeys.adding')
                            : t('console.settings.passkeys.add')}
                    </Button>
                </div>
                <ul className="divide-y divide-mist/60 rounded-md border border-mist/60">
                    {passkeys.map((p) => (
                        <li
                            key={p.id}
                            className="flex items-center justify-between px-3 py-2 text-sm"
                        >
                            <span>{p.name ?? t('console.settings.passkeys.unnamed')}</span>
                            <button
                                type="button"
                                className="text-danger"
                                onClick={() => setPasskeyDeleteId(p.id)}
                            >
                                {t('console.settings.passkeys.remove')}
                            </button>
                        </li>
                    ))}
                    {passkeys.length === 0 ? (
                        <li className="px-3 py-3 text-sm text-ink-soft">
                            {t('console.settings.passkeys.empty')}
                        </li>
                    ) : null}
                </ul>
            </div>

            <ConfirmDelete
                open={passkeyDeleteId !== null}
                onOpenChange={(open) => {
                    if (!open) setPasskeyDeleteId(null);
                }}
                onConfirm={async () => {
                    if (!passkeyDeleteId) return;
                    try {
                        await apiDelete(`/api/v1/auth/passkeys/${passkeyDeleteId}`);
                        setPasskeys((prev) => prev.filter((p) => p.id !== passkeyDeleteId));
                        toast.success(t('console.settings.passkeys.removed_title'), {
                            description: t('console.settings.passkeys.removed_description'),
                        });
                    } catch (err) {
                        toast.error(t('console.settings.passkeys.remove_error'), {
                            description:
                                err instanceof ApiError
                                    ? err.message
                                    : t('console.settings.passkeys.remove_error_description'),
                        });
                        throw err;
                    }
                }}
            />
        </>
    );
}
