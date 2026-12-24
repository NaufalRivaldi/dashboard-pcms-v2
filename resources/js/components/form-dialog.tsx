import type { FormEvent, ReactNode } from 'react';
import { createContext, useContext, useEffect, useState } from 'react';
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

type FormDialogContextValue = {
    isProcessing: boolean;
    setIsProcessing: (isProcessing: boolean) => void;
};

const FormDialogContext = createContext<FormDialogContextValue>({
    isProcessing: false,
    setIsProcessing: () => {},
});

export function useIsDialogProcessing(): boolean {
    return useContext(FormDialogContext).isProcessing;
}

/** Escape first closes the list of a search field, and only then the dialog. */
function hasOpenList(target: EventTarget | null): boolean {
    return (
        target instanceof Element &&
        target.matches('[role="combobox"][aria-expanded="true"]')
    );
}

type FormDialogProps = DialogState & {
    title: string;
    description: string;
    className?: string;
    children: ReactNode;
};

/**
 * The form inside is mounted when the dialog opens, so it always starts from the selected record.
 * The dialog stays open while the form is sent, so its result is always shown.
 */
export function FormDialog({
    open,
    onOpenChange,
    title,
    description,
    className,
    children,
}: FormDialogProps) {
    const [isProcessing, setIsProcessing] = useState(false);

    const handleOpenChange = (isOpen: boolean) => {
        if (isOpen || !isProcessing) {
            onOpenChange(isOpen);
        }
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent
                className={cn(
                    'max-h-[calc(100dvh-2rem)] overflow-y-auto',
                    className,
                )}
                onEscapeKeyDown={(event) => {
                    if (hasOpenList(event.target)) {
                        event.preventDefault();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <FormDialogContext value={{ isProcessing, setIsProcessing }}>
                    {children}
                </FormDialogContext>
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
    const { setIsProcessing } = useContext(FormDialogContext);

    useEffect(() => {
        setIsProcessing(processing);

        return () => setIsProcessing(false);
    }, [processing, setIsProcessing]);

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <form onSubmit={handleSubmit} className="grid gap-6">
            <div className={cn('grid gap-6', className)}>{children}</div>

            <DialogFooter>
                <DialogClose asChild>
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={processing}
                    >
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
