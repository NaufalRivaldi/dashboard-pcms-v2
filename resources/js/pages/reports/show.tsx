import { Head } from '@inertiajs/react';
import { Trash2, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import ReportStatusBadge from '@/components/reports/report-status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import CountsDialog from '@/pages/reports/counts-dialog';
import type { CountsPart } from '@/pages/reports/counts-dialog';
import PartDialog from '@/pages/reports/part-dialog';
import PartRow from '@/pages/reports/part-row';
import { destroy, index } from '@/routes/reports';
import type {
    CountOptions,
    MonthlyReport,
    ReportPart,
    ReportPartSource,
} from '@/types';

type Props = {
    report: MonthlyReport;
    options: CountOptions;
    can: { update: boolean; delete: boolean };
};

type Selection = {
    part: ReportPart;
    source: ReportPartSource;
};

export default function ReportShow({ report, options, can }: Props) {
    const { t, formatMonth } = useTranslation();
    const [selection, setSelection] = useState<Selection | null>(null);
    const [isFilling, setIsFilling] = useState(false);
    const [counts, setCounts] = useState<CountsPart>('subjects');
    const [isViewing, setIsViewing] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const month = formatMonth(report.period);

    return (
        <>
            <Head title={`${report.branch.code} - ${month}`} />

            <div className="px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-x-4">
                    <Heading
                        title={`${report.branch.name} (${report.branch.code})`}
                        description={month}
                    />
                    <div className="mb-8 flex items-center gap-3">
                        <ReportStatusBadge status={report.status} />
                        {can.delete && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setIsDeleting(true)}
                            >
                                <Trash2 />
                                {t('Delete')}
                            </Button>
                        )}
                    </div>
                </div>

                {report.warnings.length > 0 && (
                    <Alert className="mb-6">
                        <TriangleAlert />
                        <AlertTitle>{t('Please check')}</AlertTitle>
                        <AlertDescription>
                            <ul>
                                {report.warnings.map((warning) => (
                                    <li key={warning}>{warning}</li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                <ul className="divide-y rounded-lg border">
                    {report.parts.map((part) => (
                        <PartRow
                            key={part.type}
                            report={report}
                            part={part}
                            canUpdate={can.update}
                            onFill={(source) => {
                                setSelection({ part, source });
                                setIsFilling(true);
                            }}
                            onViewCounts={(type) => {
                                setCounts(type);
                                setIsViewing(true);
                            }}
                        />
                    ))}
                </ul>
            </div>

            {selection && (
                <PartDialog
                    open={isFilling}
                    onOpenChange={setIsFilling}
                    report={report}
                    part={selection.part}
                    initialSource={selection.source}
                    options={options}
                />
            )}

            <CountsDialog
                open={isViewing}
                onOpenChange={setIsViewing}
                part={counts}
                counts={report[counts]}
            />

            <DeleteRecordDialog
                open={isDeleting}
                onOpenChange={setIsDeleting}
                title={t('Delete report')}
                name={`${report.branch.code} - ${month}`}
                route={destroy(report.id)}
            />
        </>
    );
}

ReportShow.layout = {
    breadcrumbs: [
        {
            title: translatable('Reports'),
            href: index(),
        },
        {
            title: translatable('Monthly report'),
            href: index(),
        },
    ],
};
