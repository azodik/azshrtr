import { Save } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { PasswordInput } from '@/components/PasswordInput';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/i18n/useI18n';
import { ApiError, apiPut } from '@/lib/api';
import { toast } from '@/lib/toast';

export function PasswordPanel() {
    const { t } = useI18n();
    const [currentPassword, setCurrentPassword] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [passwordPending, setPasswordPending] = useState(false);

    const savePassword = async (event: FormEvent) => {
        event.preventDefault();
        setPasswordPending(true);
        try {
            await apiPut('/api/v1/auth/password', {
                current_password: currentPassword,
                password,
                password_confirmation: passwordConfirmation,
            });
            setCurrentPassword('');
            setPassword('');
            setPasswordConfirmation('');
            toast.success(t('console.settings.password.updated'), {
                description: t('console.settings.password.updated_description'),
            });
        } catch (err) {
            toast.error(t('console.settings.password.error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.settings.password.error_description'),
            });
        } finally {
            setPasswordPending(false);
        }
    };

    return (
        <form onSubmit={savePassword} className="space-y-3 console-panel p-5">
            <h2 className="font-display text-lg font-semibold">
                {t('console.settings.password.title')}
            </h2>
            <PasswordInput
                label={t('console.settings.password.current')}
                required
                autoComplete="current-password"
                value={currentPassword}
                onChange={(e) => setCurrentPassword(e.target.value)}
            />
            <PasswordInput
                label={t('console.settings.password.new')}
                required
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
            />
            <PasswordInput
                label={t('console.settings.password.confirm')}
                required
                autoComplete="new-password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
            />
            <Button type="submit" loading={passwordPending}>
                <Save className="h-4 w-4" aria-hidden="true" />
                {passwordPending ? t('common.saving') : t('console.settings.password.update')}
            </Button>
        </form>
    );
}
