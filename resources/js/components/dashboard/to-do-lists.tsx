import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ReportStatusBadge from '@/components/reports/report-status-badge';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';
import { reportEventLabels } from '@/lib/reports';
import { index as missingReports } from '@/routes/missing-reports';
import { index as reports, show } from '@/routes/reports';
import type {
    AwaitingApproval,
    DashboardToDo,
    NotSubmitted,
    OwnReport,
} from '@/types';

const LINK = 'font-medium underline-offset-4 hover:underline';

type ListCardProps = {
    title: string;
    total?: number;
    description?: string;
    emptyText: string;
    items: ReactNode[];
    more?: ReactNode;
};

function ListCard({
    title,
    total,
    description,
    emptyText,
    items,
    more,
}: ListCardProps) {
    const { formatNumber } = useTranslation();

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2>
                        {title}
                        {total !== undefined && `: ${formatNumber(total)}`}
                    </h2>
                </CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
            </CardHeader>
            <CardContent className="grid grid-cols-1 gap-3 text-sm">
                {items.length > 0 ? (
                    <ul className="divide-y">{items}</ul>
                ) : (
                    <p className="text-muted-foreground">{emptyText}</p>
                )}
                {more}
            </CardContent>
        </Card>
    );
}

function Item({ children }: { children: ReactNode }) {
    return (
        <li className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
            {children}
        </li>
    );
}

function AwaitingApprovalList({ total, reports: waiting }: AwaitingApproval) {
    const { t, formatMonth, formatDateTime } = useTranslation();

    return (
        <ListCard
            title={t('Waiting for approval')}
            total={total}
            emptyText={t('No report is waiting for approval.')}
            items={waiting.map(({ id, branch, period, submitted_at }) => (
                <Item key={id}>
                    <Link href={show(id)} className={LINK}>
                        {`${branch.code} - ${branch.name}, ${formatMonth(period)}`}
                    </Link>
                    <span className="text-muted-foreground">
                        {t('Since :date', {
                            date: formatDateTime(submitted_at),
                        })}
                    </span>
                </Item>
            ))}
            more={
                total > waiting.length && (
                    <Link
                        href={reports({
                            query: {
                                filter: { approval: 'waiting' },
                                sort: 'submitted_at',
                            },
                        })}
                        className={LINK}
                    >
                        {t('Show all')}
                    </Link>
                )
            }
        />
    );
}

function NotSubmittedList({
    total,
    branches,
    period,
}: NotSubmitted & { period: string }) {
    const { t, formatPeriod } = useTranslation();

    return (
        <ListCard
            title={t('Not submitted yet')}
            total={total}
            description={formatPeriod(period)}
            emptyText={t('Every active branch has submitted its report.')}
            items={branches.map(({ id, code, name, state, report_id }) => (
                <Item key={id}>
                    {report_id === null ? (
                        <span>{`${code} - ${name}`}</span>
                    ) : (
                        <Link href={show(report_id)} className={LINK}>
                            {`${code} - ${name}`}
                        </Link>
                    )}
                    {state === 'draft' ? (
                        <ReportStatusBadge status="draft" />
                    ) : (
                        <Badge variant="secondary">{t('Not started')}</Badge>
                    )}
                </Item>
            ))}
            more={
                total > branches.length && (
                    <Link
                        href={missingReports({ query: { period } })}
                        className={LINK}
                    >
                        {t('Show all')}
                    </Link>
                )
            }
        />
    );
}

function OwnReportItem({ report }: { report: OwnReport }) {
    const { t, formatMonth } = useTranslation();
    const { id, period, status, sent_back } = report;

    return (
        <Item>
            <Link href={id === null ? reports() : show(id)} className={LINK}>
                {formatMonth(period)}
            </Link>
            {status === null && (
                <Badge variant="secondary">{t('Not started')}</Badge>
            )}
            {status !== null && !sent_back && (
                <ReportStatusBadge status={status} />
            )}
            {sent_back && (
                <Badge variant="destructive">
                    {t(reportEventLabels[sent_back.step])}
                </Badge>
            )}
            {sent_back?.note && (
                <p className="basis-full wrap-anywhere whitespace-pre-line text-muted-foreground">
                    {sent_back.note}
                </p>
            )}
        </Item>
    );
}

export default function ToDoLists({
    toDo,
    period,
}: {
    toDo: DashboardToDo;
    period: string;
}) {
    const { t } = useTranslation();
    const { awaiting_approval, not_submitted, own_reports } = toDo;

    return (
        <section
            aria-label={t('To do')}
            className="grid grid-cols-1 items-start gap-6 xl:grid-cols-2"
        >
            {awaiting_approval && (
                <AwaitingApprovalList {...awaiting_approval} />
            )}
            {not_submitted && (
                <NotSubmittedList {...not_submitted} period={period} />
            )}
            {own_reports && (
                <ListCard
                    title={t('Your reports')}
                    emptyText={t('There are no active branches to show yet.')}
                    items={own_reports.map((report) => (
                        <OwnReportItem key={report.period} report={report} />
                    ))}
                />
            )}
        </section>
    );
}
