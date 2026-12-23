import { router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import type { DialogState } from '@/hooks/use-record-dialogs';
import type { RouteDefinition } from '@/wayfinder';

type Props = DialogState & {
    title: string;
    description: string;
    confirmLabel: string;
    route: RouteDefinition<'delete'> | RouteDefinition<'put'>;
};

/** Sends a request after the user confirms it, and closes when the request succeeds. */
export default function ConfirmRequestDialog({ route, ...dialog }: Props) {
    const [isProcessing, setIsProcessing] = useState(false);

    const handleConfirm = () => {
        router.visit(route, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsProcessing(true),
            onSuccess: () => dialog.onOpenChange(false),
            onFinish: () => setIsProcessing(false),
        });
    };

    return (
        <ConfirmDialog
            {...dialog}
            onConfirm={handleConfirm}
            processing={isProcessing}
        />
    );
}
