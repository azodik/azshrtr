import { Save } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { useAuth } from '@/auth/AuthContext';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiPatch } from '@/lib/api';
import { toast } from '@/lib/toast';

export function ProfilePanel() {
    const { t } = useI18n();
    const { user, setUser } = useAuth();
    const [name, setName] = useState(user?.name ?? '');
    const [profilePending, setProfilePending] = useState(false);

    useEffect(() => {
        if (user) {
            setName(user.name);
        }
    }, [user]);

    const saveProfile = async (event: FormEvent) => {
        event.preventDefault();
        setProfilePending(true);
        try {
            const data = await apiPatch<{ user: typeof user }>('/api/v1/auth/profile', { name });
            setUser(data.user);
            toast.success(t('console.settings.profile.updated'), {
                description: t('console.settings.profile.updated_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.profile.error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.profile.error_description'),
            });
        } finally {
            setProfilePending(false);
        }
    };

    if (!user) {
        return null;
    }

    return (
        <form onSubmit={saveProfile} className="space-y-3 console-panel p-5">
            <h2 className="font-display text-lg font-semibold">
                {t('console.settings.profile.title')}
            </h2>
            <label className="block text-sm font-medium">
                {t('console.settings.profile.name')}
                <input
                    required
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    className="mt-1 w-full rounded-[var(--radius-control)] border border-mist bg-paper-elevated px-3 py-2 text-sm outline-none focus:border-teal focus:ring-2 focus:ring-teal/25"
                />
            </label>
            <p className="text-sm text-ink-soft">
                {t('console.settings.profile.email', { email: user.email })}
            </p>
            <Button type="submit" loading={profilePending}>
                <Save className="h-4 w-4" aria-hidden="true" />
                {profilePending ? t('common.saving') : t('console.settings.profile.save')}
            </Button>
        </form>
    );
}
