import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import Heading from '@/components/heading';
import ReportStatusBadge from '@/components/reports/report-status-badge';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import {
    REPORT_PARTS,
    reportStatusLabels,
    toFilterOptions,
} from '@/lib/reports';
import type { StartReportOptions } from '@/pages/reports/start-report-dialog';
import StartReportDialog from '@/pages/reports/start-report-dialog';
import { index, show } from '@/routes/reports';
import type {
    Column,
    Paginated,
    ReportListItem,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    reports: Paginated<ReportListItem>;
    table: TableState;
    options: StartReportOptions & { periods: string[] };
    can: { create: boolean };
};

export default function ReportsIndex({ reports, table, options, can }: Props) {
    const { t, formatMonth, formatMoney, formatNumber } = useTranslation();
    const [isStarting, setIsStarting] = useState(false);

    const filters: TableFilter[] = [
        {
            key: 'period',
            label: translatable('Month'),
            options: options.periods.map((period) => ({
                value: period,
                label: formatMonth(period),
            })),
        },
        {
            key: 'status',
            label: translatable('Status'),
            options: toFilterOptions(reportStatusLabels),
        },
        {
            key: 'approval',
            label: translatable('Approval'),
            options: [
                {
                    value: 'waiting',
                    label: translatable('Waiting for approval'),
                },
            ],
        },
    ];

    const columns: Column<ReportListItem>[] = [
        {
            key: 'period',
            header: translatable('Month'),
            sortable: true,
            cell: (report) => (
                <Link
                    href={show(report.id)}
                    className="font-medium underline-offset-4 hover:underline"
                >
                    {formatMonth(report.period)}
                </Link>
            ),
        },
        {
            key: 'branch',
            header: translatable('Branch'),
            cell: ({ branch }) => `${branch.code} - ${branch.name}`,
        },
        {
            key: 'status',
            header: translatable('Status'),
            sortable: true,
            cell: (report) => <ReportStatusBadge status={report.status} />,
        },
        {
            key: 'parts_count',
            header: translatable('Parts'),
            cell: (report) =>
                t(':count of :total', {
                    count: report.parts_count,
                    total: REPORT_PARTS,
                }),
        },
        {
            key: 'revenue',
            header: translatable('Revenue'),
            className: 'text-right',
            cell: ({ revenue }) =>
                revenue === null ? '-' : formatMoney(revenue),
        },
        {
            key: 'active_students_count',
            header: translatable('Active students'),
            sortable: true,
            className: 'text-right',
            cell: ({ active_students_count: students }) =>
                students === null ? '-' : formatNumber(students),
        },
    ];

    return (
        <>
            <Head title={t('Reports')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Reports')}
                    description={t('The monthly numbers of every branch')}
                />

                <DataTable
                    rows={reports}
                    state={table}
                    columns={columns}
                    filters={filters}
                    rowRoute={(report) => show(report.id)}
                    searchPlaceholder={translatable('Search branch...')}
                    emptyMessage={translatable('No reports found.')}
                    actions={
                        can.create && (
                            <CreateButton
                                label={t('New report')}
                                onClick={() => setIsStarting(true)}
                            />
                        )
                    }
                />
            </div>

            <StartReportDialog
                open={isStarting}
                onOpenChange={setIsStarting}
                options={options}
            />
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Reports'),
            href: index(),
        },
    ],
};
