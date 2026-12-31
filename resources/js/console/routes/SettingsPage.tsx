import { PageHeader } from '@/components/PageHeader';
import { useI18n } from '@/i18n/useI18n';
import { useActiveOrg } from '@/workspace/useActiveOrg';
import { MfaPanel } from './settings/MfaPanel';
import { PasskeysPanel } from './settings/PasskeysPanel';
import { PasswordPanel } from './settings/PasswordPanel';
import { ProfilePanel } from './settings/ProfilePanel';
import { ThemePanel } from './settings/ThemePanel';

export function SettingsPage() {
    const { t } = useI18n();
    const org = useActiveOrg();

    return (
        <section className="space-y-8">
            <PageHeader
                title={t('console.settings.title')}
                description={t('console.settings.description')}
            />

            <ThemePanel />

            <div className="grid gap-6 lg:grid-cols-2">
                <ProfilePanel />
                <PasswordPanel />
            </div>

            <MfaPanel />

            <div className="space-y-3 console-panel p-5">
                <h2 className="font-display text-lg font-semibold">
                    {t('console.settings.email_codes.title')}
                </h2>
                <p className="text-sm text-ink-soft">
                    {t('console.settings.email_codes.description')}
                </p>
            </div>

            <PasskeysPanel />

            {org ? (
                <div className="console-panel p-5 text-sm">
                    <h2 className="font-display text-lg font-semibold">
                        {t('console.settings.workspace.title')}
                    </h2>
                    <p className="mt-2 text-ink-soft">
                        {t('console.settings.workspace.meta', {
                            name: org.name,
                            slug: org.slug,
                            role: org.role,
                        })}
                    </p>
                </div>
            ) : null}
        </section>
    );
}
