import { BookOpen, Braces } from 'lucide-react';
import type { AuthOrganization, AuthUser } from '@/auth/AuthContext';
import { NavItems } from '@/components/consoleNav';
import { OrgSwitcher } from '@/components/OrgSwitcher';
import { useI18n } from '@/i18n/useI18n';

export function ConsoleSidebar({
    org,
    user,
    onSwitchOrg,
    onCreateOrg,
    onNavigate,
}: {
    org: AuthOrganization;
    user: AuthUser;
    onSwitchOrg: (next: AuthOrganization) => void;
    onCreateOrg: () => void;
    onNavigate?: () => void;
}) {
    const { t } = useI18n();

    return (
        <div className="flex h-full min-h-0 flex-col">
            <div className="flex h-14 shrink-0 items-center gap-2 border-b border-mist/60 px-4">
                <a href="/" className="flex items-center gap-2" aria-label={t('common.brand')}>
                    <img
                        src="/images/mark.svg?v=3"
                        alt=""
                        width={26}
                        height={26}
                        className="size-6.5"
                    />
                    <span className="font-display text-base font-semibold tracking-tight">
                        {t('common.brand')}
                    </span>
                </a>
            </div>

            <div className="shrink-0 px-3 py-3">
                <OrgSwitcher
                    organizations={user.organizations}
                    active={org}
                    onSelect={onSwitchOrg}
                    onCreate={onCreateOrg}
                    className="w-full max-w-none"
                />
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto px-3 pb-4">
                <NavItems orgId={org.id} onNavigate={onNavigate} />
            </div>

            <div className="shrink-0 space-y-0.5 border-t border-mist/60 p-3">
                <a
                    href="/docs/install"
                    className="console-nav-link text-[0.8rem]"
                    target="_blank"
                    rel="noreferrer"
                >
                    <BookOpen className="size-4 opacity-70" />
                    {t('console.shell.docs')}
                </a>
                <a
                    href="/docs/api"
                    className="console-nav-link text-[0.8rem]"
                    target="_blank"
                    rel="noreferrer"
                >
                    <Braces className="size-4 opacity-70" />
                    {t('console.shell.api_reference')}
                </a>
            </div>
        </div>
    );
}
