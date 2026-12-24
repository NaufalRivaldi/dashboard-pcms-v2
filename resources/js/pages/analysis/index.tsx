import { Head } from '@inertiajs/react';
import { useState } from 'react';
import ChartCard from '@/components/charts/chart-card';
import RevenueChart from '@/components/charts/revenue-chart';
import TrendChart from '@/components/charts/trend-chart';
import FormField from '@/components/form-field';
import Heading from '@/components/heading';
import RecordSelect from '@/components/record-select';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import {
    branchGroupLabels,
    lastReportedPeriod,
    toNumber,
} from '@/lib/analysis';
import { translatable } from '@/lib/i18n';
import BreakdownCard from '@/pages/analysis/breakdown-card';
import FigureTable from '@/pages/analysis/figure-table';
import FilterForm from '@/pages/analysis/filter-form';
import RangeFields from '@/pages/analysis/range-fields';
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
} from '@/types';

const ALL_BRANCHES = 'all';

type Props = {
    range: AnalysisRange;
    selection: AnalysisSelection | null;
    filterErrors: FilterErrors;
    figures: AnalysisFigures | null;
    options: AnalysisOptions;
    limits: AnalysisLimits;
};

function AnalysisFilter({
    range,
    selection,
    filterErrors,
    options,
    limits,
}: Omit<Props, 'figures'>) {
    const { t } = useTranslation();
    const [requestedRange, setRequestedRange] = useState(range);
    const [group, setGroup] = useState<BranchGroup | null>(
        selection?.group ?? null,
    );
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
                    <Select
                        value={group ?? ALL_BRANCHES}
                        onValueChange={(value) => {
                            setGroup(
                                value === ALL_BRANCHES
                                    ? null
                                    : (value as BranchGroup),
                            );
                            setId(null);
                        }}
                    >
                        <SelectTrigger {...control} className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL_BRANCHES}>
                                {t('All branches')}
                            </SelectItem>
                            {Object.entries(branchGroupLabels).map(
                                ([value, label]) => (
                                    <SelectItem key={value} value={value}>
                                        {t(label)}
                                    </SelectItem>
                                ),
                            )}
                        </SelectContent>
                    </Select>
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
                        <RecordSelect
                            {...control}
                            value={id}
                            onChange={setId}
                            options={options[group].map((option) => ({
                                ...option,
                                is_active: true,
                            }))}
                            placeholder={t('Choose')}
                        />
                    )}
                </FormField>
            )}
        </FilterForm>
    );
}

function AnalysisCharts({
    figures,
    lastPeriod,
}: {
    figures: AnalysisFigures;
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
    const { periods, totals, subjects, education_levels } = figures;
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
                ...values(period),
            ],
        }));
    const headers = [t('Period'), t('Branches reported')];

    return (
        <div className="grid gap-6">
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
                                '',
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
                            values: ['', money(totals.royalty)],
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
                                '',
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
                rows={subjects}
                periods={periodKeys}
                chartPeriod={lastPeriod}
                seriesLabel={t('Active students')}
            />
            <BreakdownCard
                title={t('Students per education level')}
                rowHeader={t('Education level')}
                rows={education_levels}
                periods={periodKeys}
                chartPeriod={lastPeriod}
                seriesLabel={t('Active students')}
            />
        </div>
    );
}

export default function AnalysisIndex({ figures, ...filter }: Props) {
    const { t, formatPeriod } = useTranslation();
    const { range, selection } = filter;
    const lastPeriod = figures && lastReportedPeriod([figures]);

    return (
        <>
            <Head title={t('Analysis')} />

            <div className="px-4 py-6">
                <Heading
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
                        {t(':from to :to', {
                            from: formatPeriod(range.from),
                            to: formatPeriod(range.to),
                        })}
                    </p>
                )}
                {figures && lastPeriod && (
                    <AnalysisCharts figures={figures} lastPeriod={lastPeriod} />
                )}
                {figures && !lastPeriod && (
                    <p className="rounded-lg border p-8 text-center text-muted-foreground">
                        {t('There are no approved reports in this period.')}
                    </p>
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
