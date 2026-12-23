import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type ControlProps = {
    id: string;
    'aria-invalid': boolean;
    'aria-describedby': string | undefined;
};

type Props = {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    className?: string;
    children: (control: ControlProps) => ReactNode;
};

/** A label, a control, and its hint or error, linked for screen readers. */
export default function FormField({
    id,
    label,
    error,
    hint,
    className,
    children,
}: Props) {
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;

    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={id}>{label}</Label>
            {children({
                id,
                'aria-invalid': Boolean(error),
                'aria-describedby':
                    [hintId, errorId].filter(Boolean).join(' ') || undefined,
            })}
            {hint && (
                <p id={hintId} className="text-sm text-muted-foreground">
                    {hint}
                </p>
            )}
            <InputError id={errorId} message={error} />
        </div>
    );
}
