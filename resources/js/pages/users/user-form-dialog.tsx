import { useForm, usePage } from '@inertiajs/react';
import ActiveField from '@/components/active-field';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import RecordSelect from '@/components/record-select';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { userRoles } from '@/lib/user-roles';
import { store, update } from '@/routes/users';
import type { ManagedUser, RecordOption, UserRole } from '@/types';

type FormProps = {
    user: ManagedUser | null;
    branches: RecordOption[];
    onSaved: () => void;
};

type UserFormData = {
    name: string;
    username: string;
    email: string;
    role: UserRole | '';
    branch_id: number | null;
    is_active: boolean;
};

function UserForm({ user, branches, onSaved }: FormProps) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const isOwnAccount = user?.id === auth.user.id;
    const { data, setData, submit, processing, errors } = useForm<UserFormData>(
        {
            name: user?.name ?? '',
            username: user?.username ?? '',
            email: user?.email ?? '',
            role: user?.role ?? '',
            branch_id: user?.branch_id ?? null,
            is_active: user?.is_active ?? true,
        },
    );

    const handleSubmit = () => {
        submit(user ? update(user.id) : store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm onSubmit={handleSubmit} processing={processing}>
            <FormField id="name" label={t('Name')} error={errors.name}>
                {(control) => (
                    <Input
                        {...control}
                        value={data.name}
                        onChange={(event) =>
                            setData('name', event.target.value)
                        }
                        maxLength={255}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField
                id="username"
                label={t('Username')}
                error={errors.username}
                hint={t(
                    '3 to 50 letters, digits, dots, hyphens or underscores.',
                )}
            >
                {(control) => (
                    <Input
                        {...control}
                        value={data.username}
                        onChange={(event) =>
                            setData('username', event.target.value)
                        }
                        className="lowercase"
                        autoCapitalize="none"
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField id="email" label={t('Email')} error={errors.email}>
                {(control) => (
                    <Input
                        {...control}
                        type="email"
                        value={data.email}
                        onChange={(event) =>
                            setData('email', event.target.value)
                        }
                        maxLength={255}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField
                id="role"
                label={t('Role')}
                error={errors.role}
                hint={
                    isOwnAccount
                        ? t('You cannot change your own role or status.')
                        : undefined
                }
            >
                {(control) => (
                    <Select
                        value={data.role}
                        onValueChange={(role) =>
                            setData('role', role as UserRole)
                        }
                        disabled={isOwnAccount}
                    >
                        <SelectTrigger {...control} className="w-full">
                            <SelectValue placeholder={t('Choose a role')} />
                        </SelectTrigger>
                        <SelectContent avoidCollisions>
                            {userRoles.map((role) => (
                                <SelectItem key={role.value} value={role.value}>
                                    {t(role.label)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </FormField>

            {data.role === 'branch_user' && (
                <FormField
                    id="branch_id"
                    label={t('Branch')}
                    error={errors.branch_id}
                >
                    {(control) => (
                        <RecordSelect
                            {...control}
                            value={data.branch_id}
                            onChange={(value) => setData('branch_id', value)}
                            options={branches}
                            placeholder={t('Choose a branch')}
                        />
                    )}
                </FormField>
            )}

            <ActiveField
                checked={data.is_active}
                onChange={(checked) => setData('is_active', checked)}
                error={errors.is_active}
                disabled={isOwnAccount}
            />
        </DialogForm>
    );
}

type Props = DialogState & {
    user: ManagedUser | null;
    branches: RecordOption[];
};

export default function UserFormDialog({ user, branches, ...dialog }: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={user ? t('Edit user') : t('New user')}
            description={
                user
                    ? t('A user who is not active cannot sign in.')
                    : t('A temporary password is shown after saving.')
            }
        >
            <UserForm
                user={user}
                branches={branches}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
