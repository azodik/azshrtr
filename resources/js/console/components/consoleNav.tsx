import {
    Activity,
    BarChart3,
    CreditCard,
    FileKey2,
    FileText,
    KeyRound,
    Link2,
    QrCode,
    ScrollText,
    Settings,
    Share2,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { NavLink } from 'react-router';
import { useI18n } from '@/i18n/useI18n';
import { cn } from '@/lib/cn';

type NavItem = {
    to: string;
    labelKey: string;
    end?: boolean;
    icon: ReactNode;
};

type NavGroup = {
    labelKey: string;
    items: NavItem[];
};

const navGroups: NavGroup[] = [
    {
        labelKey: 'console.nav.group.workspace',
        items: [
            {
                to: '',
                labelKey: 'console.nav.overview',
                end: true,
                icon: <Activity className="size-4" />,
            },
            { to: 'links', labelKey: 'console.nav.links', icon: <Link2 className="size-4" /> },
            {
                to: 'analytics',
                labelKey: 'console.nav.analytics',
                icon: <BarChart3 className="size-4" />,
            },
            { to: 'qr', labelKey: 'console.nav.qr', icon: <QrCode className="size-4" /> },
            { to: 'domains', labelKey: 'console.nav.domains', icon: <Share2 className="size-4" /> },
        ],
    },
    {
        labelKey: 'console.nav.group.developers',
        items: [
            {
                to: 'api-keys',
                labelKey: 'console.nav.api_keys',
                icon: <KeyRound className="size-4" />,
            },
            {
                to: 'api-logs',
                labelKey: 'console.nav.api_logs',
                icon: <ScrollText className="size-4" />,
            },
            { to: 'audit', labelKey: 'console.nav.audit', icon: <FileText className="size-4" /> },
            {
                to: 'import-export',
                labelKey: 'console.nav.import_export',
                icon: <FileKey2 className="size-4" />,
            },
        ],
    },
    {
        labelKey: 'console.nav.group.account',
        items: [
            { to: 'members', labelKey: 'console.nav.members', icon: <Users className="size-4" /> },
            {
                to: 'billing',
                labelKey: 'console.nav.billing',
                icon: <CreditCard className="size-4" />,
            },
            {
                to: 'settings',
                labelKey: 'console.nav.settings',
                icon: <Settings className="size-4" />,
            },
        ],
    },
];

export function suffixAfterOrg(pathname: string, orgId: string): string {
    const prefix = `/${orgId}`;
    if (!pathname.startsWith(prefix)) {
        return '';
    }
    return pathname.slice(prefix.length).replace(/^\//, '');
}

export function NavItems({
    orgId,
    onNavigate,
    className,
}: {
    orgId: string;
    onNavigate?: () => void;
    className?: string;
}) {
    const { t } = useI18n();

    return (
        <nav
            className={cn('flex flex-col gap-5', className)}
            aria-label={t('console.nav.aria_label')}
        >
            {navGroups.map((group) => (
                <div key={group.labelKey} className="space-y-1">
                    <p className="px-3 text-[0.65rem] font-semibold tracking-[0.14em] text-ink-soft/70 uppercase">
                        {t(group.labelKey)}
                    </p>
                    <div className="flex flex-col gap-0.5">
                        {group.items.map((item) => (
                            <NavLink
                                key={item.to}
                                to={item.to === '' ? `/${orgId}` : `/${orgId}/${item.to}`}
                                end={item.end ?? false}
                                onClick={onNavigate}
                                className={({ isActive }) =>
                                    cn('console-nav-link', isActive && 'is-active')
                                }
                            >
                                <span className="opacity-70">{item.icon}</span>
                                {t(item.labelKey)}
                            </NavLink>
                        ))}
                    </div>
                </div>
            ))}
        </nav>
    );
}
