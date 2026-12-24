import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    warnings: string[];
    className?: string;
};

export default function ReportWarnings({ warnings, className }: Props) {
    const { t } = useTranslation();

    if (warnings.length === 0) {
        return null;
    }

    return (
        <Alert className={className}>
            <TriangleAlert />
            <AlertTitle>{t('Please check')}</AlertTitle>
            <AlertDescription>
                <ul>
                    {warnings.map((warning) => (
                        <li key={warning}>{warning}</li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}
