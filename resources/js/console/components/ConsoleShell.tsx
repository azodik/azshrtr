import { Menu } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Navigate, Outlet, useLocation, useNavigate } from 'react-router';
import { type AuthOrganization, useAuth } from '@/auth/AuthContext';
import { suffixAfterOrg } from '@/components/consoleNav';
import { ConsoleSidebar } from '@/components/consoleSidebar';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { OrgSwitcher } from '@/components/OrgSwitcher';
import { ThemeSwitcher } from '@/components/ThemeSwitcher';
import { UserMenu } from '@/components/UserMenu';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetTrigger } from '@/components/ui/sheet';
import { useI18n } from '@/i18n/useI18n';
import { writeLastOrgId } from '@/lib/activeOrg';
import { ApiError, apiPost } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useActiveOrg } from '@/workspace/useActiveOrg';

export function ConsoleShell() {
    const { t } = useI18n();
    const { user, logout, setUser, refresh } = useAuth();
    const org = useActiveOrg();
    const navigate = useNavigate();
    const location = useLocation();
    const [creating, setCreating] = useState(false);
    const [orgName, setOrgName] = useState('');
    const [pending, setPending] = useState(false);
    const [mobileNavOpen, setMobileNavOpen] = useState(false);

    if (!org || !user) {
        return <Navigate to="/login" replace />;
    }

    const switchOrg = (next: AuthOrganization) => {
        writeLastOrgId(next.id);
        const suffix = suffixAfterOrg(location.pathname, org.id);
        void navigate(suffix ? `/${next.id}/${suffix}` : `/${next.id}`);
    };

    const onCreateOrg = async (event: FormEvent) => {
        event.preventDefault();
        setPending(true);
        try {
            const data = await apiPost<{
                organization: AuthOrganization;
                organizations: AuthOrganization[];
            }>('/api/v1/organizations', { name: orgName.trim() });
            setUser({ ...user, organizations: data.organizations });
            writeLastOrgId(data.organization.id);
            setCreating(false);
            setOrgName('');
            toast.success(t('console.shell.create_org.success_title'), {
                description: t('console.shell.create_org.success_description'),
            });
            void navigate(`/${data.organization.id}`);
            void refresh();
        } catch (err) {
            toast.error(t('console.shell.create_org.error'), {
                description:
                    err instanceof ApiError
                        ? err.message
                        : t('console.shell.create_org.error_description'),
            });
        } finally {
            setPending(false);
        }
    };

    const sidebar = (
        <ConsoleSidebar
            org={org}
            user={user}
            onSwitchOrg={(next) => {
                setMobileNavOpen(false);
                switchOrg(next);
            }}
            onCreateOrg={() => {
                setMobileNavOpen(false);
                setCreating(true);
            }}
            onNavigate={() => setMobileNavOpen(false)}
        />
    );

    return (
        <div className="console-shell az-shell-motion flex min-h-screen w-full">
            <aside className="sticky top-0 hidden h-screen w-64 shrink-0 border-r border-mist/60 bg-paper/60 lg:block">
                {sidebar}
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="sticky top-0 z-40 border-b border-mist/60 bg-paper/80 backdrop-blur-md">
                    <div className="flex h-14 items-center justify-between gap-2 px-4 sm:px-6 lg:px-8">
                        <div className="flex min-w-0 flex-1 items-center gap-2">
                            <Sheet open={mobileNavOpen} onOpenChange={setMobileNavOpen}>
                                <SheetTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="shrink-0 lg:hidden"
                                        aria-label={t('console.shell.open_navigation')}
                                    >
                                        <Menu className="h-4 w-4" />
                                    </Button>
                                </SheetTrigger>
                                <SheetContent side="left" className="w-[min(100%,17rem)] p-0">
                                    {sidebar}
                                </SheetContent>
                            </Sheet>
                            <div className="min-w-0 lg:hidden">
                                <OrgSwitcher
                                    organizations={user.organizations}
                                    active={org}
                                    onSelect={switchOrg}
                                    onCreate={() => setCreating(true)}
                                    className="min-w-0 max-w-[12rem] sm:max-w-[16rem]"
                                />
                            </div>
                            <p className="hidden truncate text-sm text-ink-soft/80 lg:block">
                                {org.name}
                            </p>
                        </div>

                        <div className="flex shrink-0 items-center gap-1 sm:gap-1.5">
                            <ThemeSwitcher className="px-2 sm:px-2.5" />
                            <LanguageSwitcher className="px-2 sm:px-2.5" />
                            <UserMenu
                                user={user}
                                orgId={org.id}
                                onSignOut={() => {
                                    void logout();
                                }}
                            />
                        </div>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <Outlet />
                </main>
            </div>

            <Dialog open={creating} onOpenChange={setCreating}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('console.shell.create_org.title')}</DialogTitle>
                        <DialogDescription>
                            {t('console.shell.create_org.description')}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={(e) => void onCreateOrg(e)} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="org-name">
                                {t('console.shell.create_org.name_label')}
                            </Label>
                            <Input
                                id="org-name"
                                required
                                value={orgName}
                                onChange={(e) => setOrgName(e.target.value)}
                                placeholder={t('console.shell.create_org.name_placeholder')}
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setCreating(false);
                                }}
                            >
                                {t('common.cancel')}
                            </Button>
                            <Button type="submit" disabled={pending}>
                                {pending
                                    ? t('console.shell.create_org.submitting')
                                    : t('console.shell.create_org.submit')}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
