import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { reportPartLabels, studentsIn } from '@/lib/reports';
import type { CountsPart } from '@/pages/reports/counts-dialog';
import { index as paymentsIndex } from '@/routes/reports/payments';
import type {
    MonthlyReport,
    ReportFillSource,
    ReportPart,
    ReportPartSource,
} from '@/types';

type Props = {
    report: MonthlyReport;
    part: ReportPart;
    canUpdate: boolean;
    onFill: (source: ReportFillSource) => void;
    onViewCounts: (part: CountsPart) => void;
};

export default function PartRow({
    report,
    part,
    canUpdate,
    onFill,
    onViewCounts,
}: Props) {
    const { t } = useTranslation();

    return (
        <li className="flex flex-col gap-3 p-4 xl:flex-row xl:items-center">
            <div className="min-w-0 flex-1 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <h3 className="font-medium">
                        {t(reportPartLabels[part.type])}
                    </h3>
                    <SourceBadge source={part.source} />
                    {part.edited_by && (
                        <Badge variant="outline">{t('Edited by hand')}</Badge>
                    )}
                    {canUpdate && part.source !== 'uploaded' && (
                        <span className="text-sm wrap-anywhere text-muted-foreground">
                            {t('File')}: {part.expected_filename}
                        </span>
                    )}
                </div>
                <PartHistory part={part} />
            </div>

            <PartTotal report={report} part={part} />

            <div className="flex flex-wrap gap-2 xl:w-72 xl:justify-end">
                <ViewButton
                    report={report}
                    part={part}
                    onViewCounts={onViewCounts}
                />
                {canUpdate && part.source && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            onFill(
                                part.source === 'uploaded'
                                    ? 'uploaded'
                                    : 'manual',
                            )
                        }
                    >
                        {t('Replace')}
                    </Button>
                )}
                {canUpdate && !part.source && (
                    <>
                        <Button size="sm" onClick={() => onFill('uploaded')}>
                            {t('Upload')}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => onFill('manual')}
                        >
                            {t('Enter by hand')}
                        </Button>
                    </>
                )}
            </div>
        </li>
    );
}

const sourceLabels: Record<ReportPartSource, string> = {
    uploaded: translatable('Uploaded'),
    manual: translatable('Entered by hand'),
    confirmed_zero: translatable('Confirmed as zero'),
    migrated: translatable('From the old app'),
};

function SourceBadge({ source }: { source: ReportPartSource | null }) {
    const { t } = useTranslation();

    if (source === null) {
        return <Badge variant="outline">{t('Missing')}</Badge>;
    }

    return <Badge variant="secondary">{t(sourceLabels[source])}</Badge>;
}

function PartHistory({ part }: { part: ReportPart }) {
    const { t, formatDateTime } = useTranslation();

    return (
        <div className="text-sm break-words text-muted-foreground">
            {part.provided_by && part.provided_at && (
                <p>
                    {part.original_filename && `${part.original_filename}, `}
                    {t('by :name on :time', {
                        name: part.provided_by,
                        time: formatDateTime(part.provided_at),
                    })}
                </p>
            )}
            {part.edited_by && part.edited_at && (
                <p>
                    {t('Last edited by :name on :time', {
                        name: part.edited_by,
                        time: formatDateTime(part.edited_at),
                    })}
                </p>
            )}
        </div>
    );
}

function PartTotal({
    report,
    part,
}: {
    report: MonthlyReport;
    part: ReportPart;
}) {
    const { t, formatMoney, formatNumber } = useTranslation();

    if (part.type === 'payments') {
        const { registration_revenue: registration, course_revenue: course } =
            report;

        return registration === null || course === null ? null : (
            <div className="xl:text-right">
                <p className="font-medium">
                    {formatMoney(Number(registration) + Number(course))}
                </p>
                <p className="text-sm text-muted-foreground">
                    {t('Registration')} {formatMoney(registration)},{' '}
                    {t('Course')} {formatMoney(course)}
                </p>
            </div>
        );
    }

    const students = studentsIn(report, part.type);

    return students === null ? null : (
        <p className="font-medium">
            {t(':count students', { count: formatNumber(students) })}
        </p>
    );
}

function ViewButton({
    report,
    part,
    onViewCounts,
}: Pick<Props, 'report' | 'part' | 'onViewCounts'>) {
    const { t } = useTranslation();
    const { type, source } = part;

    if (type === 'payments' && report.has_payments) {
        return (
            <Button variant="outline" size="sm" asChild>
                <Link href={paymentsIndex(report.id)}>{t('View')}</Link>
            </Button>
        );
    }

    if ((type === 'subjects' || type === 'education_levels') && source) {
        return (
            <Button
                variant="outline"
                size="sm"
                onClick={() => onViewCounts(type)}
            >
                {t('View')}
            </Button>
        );
    }

    return null;
}
