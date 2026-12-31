import type { Paginated } from '@/lib/pagination';

export type MemberRow = {
    id: string;
    role: string;
    status: string;
    joined_at: string | null;
    created_at: string | null;
    user: { id: number; name: string; email: string } | null;
};

export type InvitationRow = {
    id: string;
    email: string;
    role: string;
    expires_at: string | null;
    created_at: string | null;
    invite_url?: string;
};

export type MembersResponse = Paginated<MemberRow> & {
    invitations: InvitationRow[];
    can_manage: boolean;
};

export function roleLabel(t: (key: string) => string, value: string): string {
    return value === 'owner' || value === 'admin' || value === 'member'
        ? t(`common.role_${value}`)
        : value;
}
