import { Head } from '@inertiajs/react';
import { MessageSquareText, Trash2 } from 'lucide-react';
import { useState } from 'react';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import ReportStatusBadge from '@/components/reports/report-status-badge';
import ReportWarnings from '@/components/reports/report-warnings';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { reportEventLabels } from '@/lib/reports';
import CountsDialog from '@/pages/reports/counts-dialog';
import type { CountsPart } from '@/pages/reports/counts-dialog';
import PartDialog from '@/pages/reports/part-dialog';
import PartRow from '@/pages/reports/part-row';
import ReportHistory from '@/pages/reports/report-history';
import ReportSteps from '@/pages/reports/report-steps';
import { destroy, index } from '@/routes/reports';
import type {
    CountOptions,
    MonthlyReport,
    ReportFillSource,
    ReportPart,
    ReportStep,
} from '@/types';

type Props = {
    report: MonthlyReport;
    options: CountOptions;
    can: {
        update: boolean;
        delete: boolean;
        export: boolean;
        steps: ReportStep[];
    };
};

type Selection = {
    part: ReportPart;
    source: ReportFillSource;
};

export default function ReportShow({ report, options, can }: Props) {
    const { t, formatMonth, formatDateTime } = useTranslation();
    const [selection, setSelection] = useState<Selection | null>(null);
    const [isFilling, setIsFilling] = useState(false);
    const [counts, setCounts] = useState<CountsPart>('subjects');
    const [isViewing, setIsViewing] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const month = formatMonth(report.period);
    const [latest] = report.events;
    const reviewNote =
        report.status === 'draft' && latest?.note ? latest : null;

    return (
        <>
            <Head title={`${report.branch.code} - ${month}`} />

            <div className="px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-x-4">
                    <Heading
                        title={`${report.branch.name} (${report.branch.code})`}
                        description={month}
                    />
                    <div className="mb-8 flex flex-wrap items-center gap-3">
                        <ReportStatusBadge status={report.status} />
                        <ReportSteps
                            report={report}
                            steps={can.steps}
                            canExport={can.export}
                        />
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

                {reviewNote && (
                    <Alert role="note" className="mb-6">
                        <MessageSquareText />
                        <AlertTitle className="line-clamp-none">
                            {t(reportEventLabels[reviewNote.step])}{' '}
                            {t('by :name on :time', {
                                name: reviewNote.user,
                                time: formatDateTime(reviewNote.created_at),
                            })}
                        </AlertTitle>
                        <AlertDescription className="break-words whitespace-pre-line">
                            {reviewNote.note}
                        </AlertDescription>
                    </Alert>
                )}

                <ReportWarnings warnings={report.warnings} className="mb-6" />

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

                <ReportHistory events={report.events} />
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
                warning={
                    report.status === 'draft'
                        ? undefined
                        : report.status === 'approved'
                          ? t('This report is approved.')
                          : t('This report is waiting for approval.')
                }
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
