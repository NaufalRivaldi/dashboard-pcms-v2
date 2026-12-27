import { Head, usePage } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import ConfirmRequestDialog from '@/components/confirm-request-dialog';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import Heading from '@/components/heading';
import RowActions, { RowAction } from '@/components/row-actions';
import StatusSwitch from '@/components/status-switch';
import TemporaryPasswordDialog from '@/components/temporary-password-dialog';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { statusFilter } from '@/lib/table-filters';
import { userRoleLabel, userRoles } from '@/lib/user-roles';
import UserFormDialog from '@/pages/users/user-form-dialog';
import { index, resetAccess, status } from '@/routes/users';
import type {
    Column,
    ManagedUser,
    Paginated,
    RecordOption,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    users: Paginated<ManagedUser>;
    table: TableState;
    options: { branches: RecordOption[] };
};

const filters: TableFilter[] = [
    { key: 'role', label: translatable('Role'), options: userRoles },
    statusFilter,
];

export default function UsersIndex({ users, table, options }: Props) {
    const { t, formatNumber } = useTranslation();
    const { auth } = usePage().props;
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<ManagedUser>();

    const branchText = (user: ManagedUser): string => {
        if (user.role === 'owner') {
            return t('Branches owned: :count', {
                count: formatNumber(user.owned_branches_count),
            });
        }

        return user.branch?.name ?? '-';
    };

    const columns: Column<ManagedUser>[] = [
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (user) => user.name,
        },
        {
            key: 'username',
            header: translatable('Username'),
            sortable: true,
            cell: (user) => user.username,
        },
        {
            key: 'email',
            header: translatable('Email'),
            className: 'break-all',
            cell: (user) => user.email,
        },
        {
            key: 'role',
            header: translatable('Role'),
            cell: (user) => t(userRoleLabel(user.role)),
        },
        {
            key: 'branch',
            header: translatable('Branch'),
            cell: branchText,
        },
        {
            key: 'is_active',
            header: translatable('Status'),
            sortable: true,
            cell: (user) => (
                <StatusSwitch
                    record={user}
                    route={status(user.id)}
                    disabled={user.id === auth.user.id}
                />
            ),
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right',
            cell: (user) => (
                <RowActions name={user.name} onEdit={() => openForm(user)}>
                    {user.id !== auth.user.id && (
                        <RowAction
                            icon={KeyRound}
                            label={t('Reset access of :name', {
                                name: user.name,
                            })}
                            onClick={() => openConfirm(user)}
                        />
                    )}
                </RowActions>
            ),
        },
    ];

    return (
        <>
            <Head title={t('Users')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Users')}
                    description={t('Manage who can sign in and what they see')}
                />

                <DataTable
                    rows={users}
                    state={table}
                    columns={columns}
                    filters={filters}
                    searchPlaceholder={translatable(
                        'Search name, username or email...',
                    )}
                    emptyMessage={translatable('No users found.')}
                    actions={
                        <CreateButton
                            label={t('New user')}
                            onClick={() => openForm(null)}
                        />
                    }
                />
            </div>

            <UserFormDialog
                {...form}
                user={selected}
                branches={options.branches}
            />

            {selected && (
                <ConfirmRequestDialog
                    {...confirm}
                    title={t('Reset access')}
                    description={t(
                        ':name gets a new temporary password. Two-factor sign-in and passkeys are removed.',
                        { name: selected.name },
                    )}
                    confirmLabel={t('Reset access')}
                    route={resetAccess(selected.id)}
                />
            )}

            <TemporaryPasswordDialog />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Users'),
            href: index(),
        },
    ],
};
