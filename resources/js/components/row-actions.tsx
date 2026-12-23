import { Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    name: string;
    onEdit: () => void;
    onDelete?: () => void;
};

export default function RowActions({ name, onEdit, onDelete }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Button
                variant="ghost"
                size="icon"
                className="size-8"
                aria-label={t('Edit :name', { name })}
                onClick={onEdit}
            >
                <Pencil />
            </Button>
            {onDelete && (
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8 text-destructive hover:text-destructive"
                    aria-label={t('Delete :name', { name })}
                    onClick={onDelete}
                >
                    <Trash2 />
                </Button>
            )}
        </>
    );
}
