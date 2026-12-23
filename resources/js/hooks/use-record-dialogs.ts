import { useState } from 'react';

export type DialogState = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type UseRecordDialogsReturn<T> = {
    selected: T | null;
    form: DialogState;
    confirm: DialogState;
    openForm: (record: T | null) => void;
    openConfirm: (record: T) => void;
};

/** The dialogs of a list page: one form for a new or selected record, and one to confirm an action on it. */
export function useRecordDialogs<
    T extends { id: number },
>(): UseRecordDialogsReturn<T> {
    const [selected, setSelected] = useState<T | null>(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);

    return {
        selected,
        form: { open: isFormOpen, onOpenChange: setIsFormOpen },
        confirm: { open: isConfirmOpen, onOpenChange: setIsConfirmOpen },
        openForm: (record) => {
            setSelected(record);
            setIsFormOpen(true);
        },
        openConfirm: (record) => {
            setSelected(record);
            setIsConfirmOpen(true);
        },
    };
}
