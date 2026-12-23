import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';

export default function StatusBadge({ isActive }: { isActive: boolean }) {
    const { t } = useTranslation();

    return (
        <Badge variant={isActive ? 'secondary' : 'outline'}>
            {isActive ? t('Active') : t('Inactive')}
        </Badge>
    );
}
