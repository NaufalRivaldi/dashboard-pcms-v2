import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import UpdatePasswordForm from '@/components/update-password-form';
import { logout } from '@/routes';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';

type Props = {
    passwordRules: string;
};

export default function ChangePassword({ passwordRules }: Props) {
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Change your password')} />

            <UpdatePasswordForm
                passwordRules={passwordRules}
                submitLabel={t('Change password')}
            />

            <TextLink
                href={logout()}
                as="button"
                className="mx-auto block text-sm"
            >
                {t('Log out')}
            </TextLink>
        </>
    );
}

ChangePassword.layout = {
    title: translatable('Change your password'),
    description: translatable('Choose a new password before you continue.'),
};
