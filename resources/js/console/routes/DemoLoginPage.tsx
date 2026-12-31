import { useEffect, useRef, useState } from 'react';
import { Navigate } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { ApiError, apiPost, syncCsrfToken } from '@/lib/api';

export function DemoLoginPage() {
    const { user, loading, setUser } = useAuth();
    const [error, setError] = useState<string | null>(null);
    const started = useRef(false);

    useEffect(() => {
        if (started.current || loading || user) {
            return;
        }
        started.current = true;
        void apiPost<{ user: Parameters<typeof setUser>[0]; csrf_token?: string }>(
            '/api/v1/auth/demo',
            {},
        )
            .then((data) => {
                syncCsrfToken(data.csrf_token);
                setUser(data.user);
            })
            .catch((err: unknown) => {
                setError(
                    err instanceof ApiError && err.status !== 404
                        ? err.message
                        : 'Demo mode is disabled on this instance. Set AZSHRTR_DEMO_ENABLED=true and seed the demo account.',
                );
            });
    }, [loading, user, setUser]);

    if (!loading && user) {
        return <Navigate to="/" replace />;
    }

    return (
        <div className="flex min-h-[60vh] items-center justify-center p-6">
            <div className="console-panel max-w-md space-y-3 p-6 text-center">
                <p className="font-display text-lg font-semibold">
                    {error ? 'Demo unavailable' : 'Opening the live demo…'}
                </p>
                <p className="text-sm text-ink-soft">
                    {error ??
                        'Signing you into a read-only demo workspace so you can explore links, QR, and API traces.'}
                </p>
            </div>
        </div>
    );
}
