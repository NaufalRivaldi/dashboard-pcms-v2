import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import UpdatePasswordForm from '@/components/update-password-form';
import { logout } from '@/routes';

type Props = {
    passwordRules: string;
};

export default function ChangePassword({ passwordRules }: Props) {
    return (
        <>
            <Head title="Change your password" />

            <UpdatePasswordForm
                passwordRules={passwordRules}
                submitLabel="Change password"
            />

            <TextLink
                href={logout()}
                as="button"
                className="mx-auto block text-sm"
            >
                Log out
            </TextLink>
        </>
    );
}

ChangePassword.layout = {
    title: 'Change your password',
    description: 'Choose a new password before you continue.',
};
