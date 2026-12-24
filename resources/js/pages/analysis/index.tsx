import { Head } from '@inertiajs/react';
import { useState } from 'react';
import ChartCard from '@/components/charts/chart-card';
import RevenueChart from '@/components/charts/revenue-chart';
import TrendChart from '@/components/charts/trend-chart';
import FormField from '@/components/form-field';
import { useTranslation } from '@/hooks/use-translation';
import {
    branchGroupLabels,
    lastReportedPeriod,
    toNumber,
} from '@/lib/analysis';
import { translatable } from '@/lib/i18n';
import BreakdownCard from '@/pages/analysis/breakdown-card';
import EmptyFigures from '@/pages/analysis/empty-figures';
import FigureTable from '@/pages/analysis/figure-table';
import FilterForm from '@/pages/analysis/filter-form';
import { GroupRecordSelect, GroupSelect } from '@/pages/analysis/group-selects';
import PrintableHeading from '@/pages/analysis/printable-heading';
import RangeFields, { RangeText } from '@/pages/analysis/range-fields';
import { index } from '@/routes/analysis';
import type {
    AnalysisFigures,
    AnalysisLimits,
    AnalysisOptions,
    AnalysisRange,
    AnalysisSelection,
    BranchGroup,
    FilterErrors,
    PeriodFigures,
    PeriodUnit,
} from '@/types';

type Props = {
    range: AnalysisRange;
    /** What was asked for, also when the choice in it is refused. */
    group: BranchGroup | null;
    selection: AnalysisSelection | null;
    filterErrors: FilterErrors;
    figures: AnalysisFigures | null;
    options: AnalysisOptions;
    limits: AnalysisLimits;
};

function AnalysisFilter({
    range,
    group: initialGroup,
    selection,
    filterErrors,
    options,
    limits,
}: Omit<Props, 'figures'>) {
    const { t } = useTranslation();
    const [requestedRange, setRequestedRange] = useState(range);
    const [group, setGroup] = useState(initialGroup);
    const [id, setId] = useState<number | null>(selection?.id ?? null);

    return (
        <FilterForm
            query={{
                ...requestedRange,
                ...(group !== null && { group, id }),
            }}
        >
            <RangeFields
                value={requestedRange}
                onChange={setRequestedRange}
                limits={limits}
                errors={filterErrors}
            />

            <FormField
                id="group"
                label={t('Show')}
                error={filterErrors.group}
                className="lg:w-40"
            >
                {(control) => (
                    <GroupSelect
                        {...control}
                        value={group}
                        onChange={(value) => {
                            setGroup(value);
                            setId(null);
                        }}
                        allowsAll
                    />
                )}
            </FormField>

            {group !== null && (
                <FormField
                    id="id"
                    label={t(branchGroupLabels[group])}
                    error={filterErrors.id}
                    className="lg:w-64"
                >
                    {(control) => (
                        <GroupRecordSelect
                            {...control}
                            value={id}
                            onChange={setId}
                            records={options[group]}
                        />
                    )}
                </FormField>
            )}
        </FilterForm>
    );
}

function AnalysisCharts({
    figures,
    unit,
    lastPeriod,
}: {
    figures: AnalysisFigures;
    unit: PeriodUnit;
    lastPeriod: string;
}) {
    const {
        t,
        formatMoney,
        formatMoneyShort,
        formatNumber,
        formatPeriod,
        formatPeriodShort,
    } = useTranslation();
    const { periods, totals } = figures;
    const periodKeys = periods.map(({ period }) => period);

    const money = (amount: string | null) =>
        amount === null ? '-' : formatMoney(amount);
    const count = (value: number | null) =>
        value === null ? '-' : formatNumber(value);
    const rows = (values: (period: PeriodFigures) => string[]) =>
        periods.map((period) => ({
            label: formatPeriod(period.period),
            values: [
                t(':count of :total', {
                    count: formatNumber(period.branches),
                    total: formatNumber(figures.branches),
                }),
                ...(unit === 'year'
                    ? [
                          t(':count of :total', {
                              count: formatNumber(period.reports),
                              total: formatNumber(period.expected_reports),
                          }),
                      ]
                    : []),
                ...values(period),
            ],
        }));
    const headers = [
        t('Period'),
        t('Branches reported'),
        ...(unit === 'year' ? [t('Approved monthly reports')] : []),
    ];
    const withoutTotal = headers.slice(1).map(() => '');

    return (
        <div className="grid gap-6 print:block">
            <ChartCard
                title={t('Revenue')}
                chart={
                    <RevenueChart
                        items={periods.map((period) => ({
                            ...period,
                            key: period.period,
                            label: formatPeriod(period.period),
                            shortLabel: formatPeriodShort(period.period),
                        }))}
                    />
                }
                table={
                    <FigureTable
                        caption={t('Revenue')}
                        headers={[
                            ...headers,
                            t('Registration'),
                            t('Course'),
                            t('Total'),
                        ]}
                        rows={rows(({ registration, course, total }) => [
                            money(registration),
                            money(course),
                            money(total),
                        ])}
                        total={{
                            label: t('Total'),
                            values: [
                                ...withoutTotal,
                                money(totals.registration),
                                money(totals.course),
                                money(totals.total),
                            ],
                        }}
                    />
                }
            />

            <ChartCard
                title={t('Royalty')}
                chart={
                    <TrendChart
                        periods={periodKeys}
                        series={[
                            {
                                label: t('Royalty'),
                                values: periods.map(({ royalty }) =>
                                    toNumber(royalty),
                                ),
                            },
                        ]}
                        format={formatMoney}
                        formatAxis={formatMoneyShort}
                    />
                }
                table={
                    <FigureTable
                        caption={t('Royalty')}
                        headers={[...headers, t('Royalty')]}
                        rows={rows(({ royalty }) => [money(royalty)])}
                        total={{
                            label: t('Total'),
                            values: [...withoutTotal, money(totals.royalty)],
                        }}
                    />
                }
            />

            <ChartCard
                title={t('Active students')}
                chart={
                    <TrendChart
                        periods={periodKeys}
                        series={[
                            {
                                label: t('Active students'),
                                values: periods.map(({ active }) => active),
                            },
                        ]}
                        format={formatNumber}
                        formatAxis={formatNumber}
                    />
                }
                table={
                    <FigureTable
                        caption={t('Active students')}
                        headers={[
                            ...headers,
                            t('Active'),
                            t('New students'),
                            t('Leaving students'),
                            t('Students on leave'),
                        ]}
                        rows={rows((period) => [
                            count(period.active),
                            count(period.new),
                            count(period.leaving),
                            count(period.on_leave),
                        ])}
                        total={{
                            label: t('Total'),
                            values: [
                                ...withoutTotal,
                                '',
                                count(totals.new),
                                count(totals.leaving),
                                '',
                            ],
                        }}
                    />
                }
            />

            <BreakdownCard
                title={t('Students per subject')}
                rowHeader={t('Subject')}
                kind="subjects"
                series={[{ label: t('Active students'), figures }]}
                chartPeriod={lastPeriod}
            />
            <BreakdownCard
                title={t('Students per education level')}
                rowHeader={t('Education level')}
                kind="education_levels"
                series={[{ label: t('Active students'), figures }]}
                chartPeriod={lastPeriod}
            />
        </div>
    );
}

export default function AnalysisIndex({ figures, ...filter }: Props) {
    const { t } = useTranslation();
    const { range, selection } = filter;
    const lastPeriod = figures && lastReportedPeriod([figures]);

    return (
        <>
            <Head title={t('Analysis')} />

            <div className="px-4 py-6">
                <PrintableHeading
                    title={t('Analysis')}
                    description={t('Approved numbers of active branches')}
                />

                <AnalysisFilter {...filter} />

                {figures && (
                    <p className="mb-4 font-medium">
                        {selection
                            ? `${t(branchGroupLabels[selection.group])}: ${selection.name}`
                            : t('All branches')}
                        {', '}
                        <RangeText range={range} />
                    </p>
                )}
                {figures && lastPeriod && (
                    <AnalysisCharts
                        figures={figures}
                        unit={range.unit}
                        lastPeriod={lastPeriod}
                    />
                )}
                {figures && !lastPeriod && (
                    <EmptyFigures>
                        {t('There are no approved reports in this period.')}
                    </EmptyFigures>
                )}
            </div>
        </>
    );
}

AnalysisIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Analysis'),
            href: index(),
        },
    ],
};
