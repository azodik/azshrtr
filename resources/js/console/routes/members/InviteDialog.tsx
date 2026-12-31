import { Check, Copy, Send, X } from 'lucide-react';
import type { FormEvent } from 'react';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/i18n/useI18n';

export function InviteDialog({
    open,
    onOpenChange,
    email,
    onEmailChange,
    role,
    onRoleChange,
    pending,
    inviteUrl,
    onSubmit,
    onCopy,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    email: string;
    onEmailChange: (value: string) => void;
    role: string;
    onRoleChange: (value: string) => void;
    pending: boolean;
    inviteUrl: string | null;
    onSubmit: (event: FormEvent) => void;
    onCopy: (url: string) => void;
}) {
    const { t } = useI18n();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('console.members.invite_dialog_title')}</DialogTitle>
                    <DialogDescription>
                        {t('console.members.invite_dialog_description')}
                    </DialogDescription>
                </DialogHeader>
                {inviteUrl ? (
                    <div className="space-y-3">
                        <p className="text-sm text-success">{t('console.members.invite_sent')}</p>
                        <p className="text-xs text-ink-soft">
                            {t('console.members.invite_link_optional')}
                        </p>
                        <Input readOnly value={inviteUrl} />
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => onCopy(inviteUrl)}
                            >
                                <Copy className="h-4 w-4" aria-hidden="true" />
                                {t('console.members.copy_link')}
                            </Button>
                            <Button type="button" onClick={() => onOpenChange(false)}>
                                <Check className="h-4 w-4" aria-hidden="true" />
                                {t('common.done')}
                            </Button>
                        </div>
                    </div>
                ) : (
                    <form onSubmit={onSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="invite-email">
                                {t('console.members.invite_email')}
                            </Label>
                            <Input
                                id="invite-email"
                                type="email"
                                required
                                value={email}
                                onChange={(e) => onEmailChange(e.target.value)}
                                placeholder={t('console.members.invite_email_placeholder')}
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('console.members.invite_role')}</Label>
                            <Select value={role} onValueChange={onRoleChange}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="admin">{t('common.role_admin')}</SelectItem>
                                    <SelectItem value="member">
                                        {t('common.role_member')}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => onOpenChange(false)}
                            >
                                <X className="h-4 w-4" aria-hidden="true" />
                                {t('common.cancel')}
                            </Button>
                            <Button type="submit" disabled={pending}>
                                <Send className="h-4 w-4" aria-hidden="true" />
                                {pending
                                    ? t('console.members.sending')
                                    : t('console.members.send_invite')}
                            </Button>
                        </div>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
