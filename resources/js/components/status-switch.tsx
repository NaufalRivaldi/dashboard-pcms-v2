import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

type Props = {
    record: { name: string; is_active: boolean };
    route: RouteDefinition<'put'>;
    disabled?: boolean;
};

/** Shows the status of a record in a list, and changes it with one click. */
export default function StatusSwitch({
    record,
    route,
    disabled = false,
}: Props) {
    const { t } = useTranslation();
    const [isProcessing, setIsProcessing] = useState(false);
    const isActive = record.is_active;

    const toggle = () => {
        router.visit(route, {
            data: { is_active: !isActive },
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsProcessing(true),
            onFinish: () => setIsProcessing(false),
        });
    };

    return (
        <button
            type="button"
            role="switch"
            aria-checked={isActive}
            aria-label={`${t('Active')}: ${record.name}`}
            // Not "disabled" while saving, because that would take the keyboard focus away.
            aria-busy={isProcessing}
            disabled={disabled}
            onClick={() => !isProcessing && toggle()}
            className={cn(
                'inline-flex cursor-pointer items-center gap-2 rounded-sm align-middle outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50',
                isProcessing && 'opacity-50',
            )}
        >
            <span
                className={cn(
                    'flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 transition-colors',
                    isActive ? 'bg-primary' : 'bg-muted-foreground/40',
                )}
            >
                <span
                    className={cn(
                        'size-4 rounded-full bg-background shadow-xs transition-transform',
                        isActive && 'translate-x-4',
                    )}
                />
            </span>
            <span className={cn(!isActive && 'text-muted-foreground')}>
                {isActive ? t('Active') : t('Inactive')}
            </span>
        </button>
    );
}
