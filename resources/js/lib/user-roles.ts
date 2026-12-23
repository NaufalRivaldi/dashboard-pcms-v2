import { translatable } from '@/lib/i18n';
import type { UserRole } from '@/types';

export const userRoles: { value: UserRole; label: string }[] = [
    { value: 'admin', label: translatable('Admin') },
    { value: 'owner', label: translatable('Owner') },
    { value: 'approver', label: translatable('Approver') },
    { value: 'branch_user', label: translatable('Branch user') },
];

export function userRoleLabel(role: UserRole): string {
    return userRoles.find(({ value }) => value === role)?.label ?? role;
}
