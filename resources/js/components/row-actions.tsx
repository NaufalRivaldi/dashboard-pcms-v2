import type { LucideIcon } from 'lucide-react';
import { Pencil, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type RowActionProps = {
    icon: LucideIcon;
    label: string;
    onClick: () => void;
    className?: string;
};

export function RowAction({
    icon: Icon,
    label,
    onClick,
    className,
}: RowActionProps) {
    return (
        <Button
            variant="ghost"
            size="icon"
            className={cn('size-8', className)}
            aria-label={label}
            title={label}
            onClick={onClick}
        >
            <Icon />
        </Button>
    );
}

type Props = {
    name: string;
    onEdit: () => void;
    onDelete?: () => void;
    children?: ReactNode;
};

export default function RowActions({
    name,
    onEdit,
    onDelete,
    children,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            {children}
            <RowAction
                icon={Pencil}
                label={t('Edit :name', { name })}
                onClick={onEdit}
            />
            {onDelete && (
                <RowAction
                    icon={Trash2}
                    label={t('Delete :name', { name })}
                    className="text-destructive hover:text-destructive"
                    onClick={onDelete}
                />
            )}
        </>
    );
}
