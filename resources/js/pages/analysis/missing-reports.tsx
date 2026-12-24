import { Head, Link, router } from '@inertiajs/react';
import { useMemo } from 'react';
import DataTable from '@/components/data-table/data-table';
import { MonthSelect, YearSelect } from '@/components/period-selects';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { reportPartLabels, toFilterOptions } from '@/lib/reports';
import PrintableHeading from '@/pages/analysis/printable-heading';
import { index } from '@/routes/missing-reports';
import { show } from '@/routes/reports';
import type {
    AnalysisLimits,
    Column,
    MissingReport,
    MissingReportState,
    Paginated,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    period: string;
    limits: AnalysisLimits;
    branches: Paginated<MissingReport>;
    table: TableState;
};

const stateLabels: Record<MissingReportState, string> = {
    not_started: translatable('Not started'),
    draft: translatable('Draft'),
};

const filters: TableFilter[] = [
    {
        key: 'state',
        label: translatable('Status'),
        options: toFilterOptions(stateLabels),
    },
];

function PeriodPicker({ period, limits }: Pick<Props, 'period' | 'limits'>) {
    const { t } = useTranslation();

    const choose = (selected: string) =>
        router.get(
            index.url({ mergeQuery: { period: selected, page: null } }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return (
        <div className="grid grid-cols-[3fr_2fr] gap-2 sm:w-64">
            <MonthSelect
                aria-label={t('Month')}
                value={period}
                onChange={choose}
                latest={limits.latest}
            />
            <YearSelect
                aria-label={t('Year')}
                value={period}
                onChange={choose}
                first={Number(limits.first.slice(0, 4))}
                latest={limits.latest}
            />
        </div>
    );
}

export default function MissingReports({
    period,
    limits,
    branches,
    table,
}: Props) {
    const { t, formatPeriod } = useTranslation();
    const pageQuery = useMemo(() => ({ period }), [period]);

    const choices = [
        formatPeriod(period),
        ...(table.filter.state
            ? [t(stateLabels[table.filter.state as MissingReportState])]
            : []),
        ...(table.search ? [`"${table.search}"`] : []),
    ];

    const describeMissing = ({ state, missing_parts }: MissingReport) => {
        if (state === 'not_started') {
            return t('All parts');
        }

        return missing_parts.length === 0
            ? t('Only needs to be submitted')
            : missing_parts.map((part) => t(reportPartLabels[part])).join(', ');
    };

    const columns: Column<MissingReport>[] = [
        {
            key: 'code',
            header: translatable('Code'),
            sortable: true,
            cell: ({ code, report_id }) =>
                report_id === null ? (
                    <span className="font-medium">{code}</span>
                ) : (
                    <Link
                        href={show(report_id)}
                        className="font-medium underline underline-offset-4"
                    >
                        {code}
                    </Link>
                ),
        },
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: ({ name }) => name,
        },
        {
            key: 'owner',
            header: translatable('Owner'),
            cell: ({ owner }) => owner ?? '-',
        },
        {
            key: 'state',
            header: translatable('Status'),
            cell: ({ state }) => (
                <Badge variant={state === 'draft' ? 'outline' : 'secondary'}>
                    {t(stateLabels[state])}
                </Badge>
            ),
        },
        {
            key: 'missing_parts',
            header: translatable('Missing parts'),
            className: 'min-w-56 whitespace-normal',
            cell: describeMissing,
        },
    ];

    return (
        <>
            <Head title={t('Missing reports')} />

            <div className="px-4 py-6">
                <PrintableHeading
                    title={t('Missing reports')}
                    description={t(
                        'Active branches that have not submitted their report',
                    )}
                />

                <p className="mb-4 hidden font-medium print:block">
                    {choices.join(', ')}
                </p>

                <DataTable
                    rows={branches}
                    state={table}
                    columns={columns}
                    filters={filters}
                    searchPlaceholder={translatable(
                        'Search branch or owner...',
                    )}
                    emptyMessage={translatable('No missing reports found.')}
                    actions={<PeriodPicker period={period} limits={limits} />}
                    pageQuery={pageQuery}
                />
            </div>
        </>
    );
}

MissingReports.layout = {
    breadcrumbs: [
        {
            title: translatable('Missing reports'),
            href: index(),
        },
    ],
};
