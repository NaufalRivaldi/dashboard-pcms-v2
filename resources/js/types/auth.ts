import type { AppLocale } from '@/lib/i18n';
import type { RecordReference } from '@/types/master';

export type UserRole = 'admin' | 'owner' | 'approver' | 'branch_user';

export type User = {
    id: number;
    name: string;
    username: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: UserRole;
    is_active: boolean;
    must_change_password: boolean;
    locale: AppLocale;
    branch_id: number | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

/** A user as listed on the Users page. */
export type ManagedUser = Pick<
    User,
    'id' | 'name' | 'username' | 'email' | 'role' | 'is_active' | 'branch_id'
> & {
    branch: RecordReference | null;
    owned_branches_count: number;
};

export type TemporaryPassword = {
    username: string;
    password: string;
};

export type Auth = {
    user: User;
    can: {
        manageMasterData: boolean;
        manageUsers: boolean;
        viewAnalysis: boolean;
        compareBranches: boolean;
        viewMissingReports: boolean;
    };
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
