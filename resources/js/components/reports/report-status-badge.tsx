import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { reportStatusLabels } from '@/lib/reports';
import type { ReportStatus } from '@/types';

const variants = {
    draft: 'outline',
    submitted: 'secondary',
    approved: 'default',
} as const;

export default function ReportStatusBadge({
    status,
}: {
    status: ReportStatus;
}) {
    const { t } = useTranslation();

    return (
        <Badge variant={variants[status]}>
            {t(reportStatusLabels[status])}
        </Badge>
    );
}
