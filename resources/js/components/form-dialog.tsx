import type { FormEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type FormDialogProps = DialogState & {
    title: string;
    description: string;
    className?: string;
    children: ReactNode;
};

/** The form inside is mounted when the dialog opens, so it always starts from the selected record. */
export function FormDialog({
    open,
    onOpenChange,
    title,
    description,
    className,
    children,
}: FormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className={cn(
                    'max-h-[calc(100dvh-2rem)] overflow-y-auto',
                    className,
                )}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                {children}
            </DialogContent>
        </Dialog>
    );
}

type DialogFormProps = {
    onSubmit: () => void;
    processing: boolean;
    submitLabel?: string;
    className?: string;
    children: ReactNode;
};

export function DialogForm({
    onSubmit,
    processing,
    submitLabel,
    className,
    children,
}: DialogFormProps) {
    const { t } = useTranslation();

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <form onSubmit={handleSubmit} className="grid gap-6">
            <div className={cn('grid gap-6', className)}>{children}</div>

            <DialogFooter>
                <DialogClose asChild>
                    <Button type="button" variant="secondary">
                        {t('Cancel')}
                    </Button>
                </DialogClose>
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {submitLabel ?? t('Save')}
                </Button>
            </DialogFooter>
        </form>
    );
}
