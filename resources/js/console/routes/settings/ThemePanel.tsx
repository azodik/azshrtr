import { Monitor, Moon, Sun } from 'lucide-react';
import { useState } from 'react';
import { useAuth } from '@/auth/AuthContext';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiPatch } from '@/lib/api';
import type { ThemePreference } from '@/lib/theme';
import { toast } from '@/lib/toast';
import { useTheme } from '@/theme/ThemeProvider';

const THEME_OPTIONS: Array<{
    value: ThemePreference;
    labelKey: string;
    icon: typeof Sun;
}> = [
    { value: 'light', labelKey: 'console.theme.light', icon: Sun },
    { value: 'dark', labelKey: 'console.theme.dark', icon: Moon },
    { value: 'system', labelKey: 'console.theme.system', icon: Monitor },
];

export function ThemePanel() {
    const { t } = useI18n();
    const { setUser } = useAuth();
    const { preference, setPreference } = useTheme();
    const [themePending, setThemePending] = useState(false);

    const saveTheme = async (value: ThemePreference) => {
        setPreference(value);
        setThemePending(true);
        try {
            const data = await apiPatch<{ user: Parameters<typeof setUser>[0] }>(
                '/api/v1/auth/profile',
                { theme_preference: value },
            );
            setUser(data.user);
            toast.success(t('console.settings.theme.updated'), {
                description: t('console.settings.theme.updated_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.profile.error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.profile.error_description'),
            });
        } finally {
            setThemePending(false);
        }
    };

    return (
        <div className="console-panel space-y-3 p-5">
            <div>
                <h2 className="font-display text-lg font-semibold">
                    {t('console.settings.theme.title')}
                </h2>
                <p className="mt-1 text-sm text-ink-soft">
                    {t('console.settings.theme.description')}
                </p>
            </div>
            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                {THEME_OPTIONS.map((option) => {
                    const Icon = option.icon;
                    const selected = preference === option.value;
                    return (
                        <Button
                            key={option.value}
                            type="button"
                            variant={selected ? 'default' : 'outline'}
                            className="justify-start sm:min-w-[8.5rem]"
                            loading={themePending && selected}
                            disabled={themePending}
                            onClick={() => void saveTheme(option.value)}
                        >
                            <Icon className="size-3.5" />
                            {themePending && selected ? t('common.saving') : t(option.labelKey)}
                        </Button>
                    );
                })}
            </div>
        </div>
    );
}
