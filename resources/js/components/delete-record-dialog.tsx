import ConfirmRequestDialog from '@/components/confirm-request-dialog';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import type { RouteDefinition } from '@/wayfinder';

type Props = DialogState & {
    title: string;
    name: string;
    route: RouteDefinition<'delete'>;
};

export default function DeleteRecordDialog({ name, ...dialog }: Props) {
    const { t } = useTranslation();

    return (
        <ConfirmRequestDialog
            {...dialog}
            description={t(
                'Are you sure you want to delete ":name"? This cannot be undone.',
                { name },
            )}
            confirmLabel={t('Delete')}
        />
    );
}
