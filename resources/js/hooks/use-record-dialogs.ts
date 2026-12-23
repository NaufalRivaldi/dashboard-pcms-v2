import { useState } from 'react';

export type DialogState = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type UseRecordDialogsReturn<T> = {
    selected: T | null;
    form: DialogState;
    remove: DialogState;
    openForm: (record: T | null) => void;
    openRemove: (record: T) => void;
};

/** The dialogs of a list page: one form for a new or selected record, and one to delete it. */
export function useRecordDialogs<
    T extends { id: number },
>(): UseRecordDialogsReturn<T> {
    const [selected, setSelected] = useState<T | null>(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isRemoveOpen, setIsRemoveOpen] = useState(false);

    return {
        selected,
        form: { open: isFormOpen, onOpenChange: setIsFormOpen },
        remove: { open: isRemoveOpen, onOpenChange: setIsRemoveOpen },
        openForm: (record) => {
            setSelected(record);
            setIsFormOpen(true);
        },
        openRemove: (record) => {
            setSelected(record);
            setIsRemoveOpen(true);
        },
    };
}
