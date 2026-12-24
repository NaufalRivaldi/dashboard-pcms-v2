import ConfirmRequestDialog from '@/components/confirm-request-dialog';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import type { RouteDefinition } from '@/wayfinder';

type Props = DialogState & {
    title: string;
    name: string;
    warning?: string;
    route: RouteDefinition<'delete'>;
};

export default function DeleteRecordDialog({
    name,
    warning,
    ...dialog
}: Props) {
    const { t } = useTranslation();

    const question = t(
        'Are you sure you want to delete ":name"? This cannot be undone.',
        { name },
    );

    return (
        <ConfirmRequestDialog
            {...dialog}
            description={warning ? `${warning} ${question}` : question}
            confirmLabel={t('Delete')}
        />
    );
}
