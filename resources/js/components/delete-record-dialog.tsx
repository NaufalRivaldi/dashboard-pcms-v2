import { router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';

type Props = DialogState & {
    title: string;
    name: string;
    url: string;
};

export default function DeleteRecordDialog({
    open,
    onOpenChange,
    title,
    name,
    url,
}: Props) {
    const { t } = useTranslation();
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = () => {
        router.delete(url, {
            preserveScroll: true,
            onStart: () => setIsDeleting(true),
            onSuccess: () => onOpenChange(false),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={title}
            description={t(
                'Are you sure you want to delete ":name"? This cannot be undone.',
                { name },
            )}
            confirmLabel={t('Delete')}
            onConfirm={handleDelete}
            processing={isDeleting}
        />
    );
}
