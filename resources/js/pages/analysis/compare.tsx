import { Head } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import ChartCard from '@/components/charts/chart-card';
import TrendChart from '@/components/charts/trend-chart';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import { index } from '@/routes/compare';
import type {
    AnalysisFigures,
    AnalysisLimits,
    AnalysisOptions,
    AnalysisRange,
    BranchGroup,
    ComparedFigures,
    FilterErrors,
    PeriodFigures,
    PeriodUnit,
} from '@/types';

const MIN_CHOICES = 2;
const MAX_CHOICES = 4;
const NO_CHOICES: (number | null)[] = Array.from(
    { length: MIN_CHOICES },
    () => null,
);

type Props = {
    range: AnalysisRange;
    group: BranchGroup;
    filterErrors: FilterErrors;
    series: ComparedFigures[];
    options: AnalysisOptions;
    limits: AnalysisLimits;
};

function CompareFilter({
    range,
    group,
    filterErrors,
    series,
    options,
    limits,
}: Props) {
    const { t } = useTranslation();
    const [requestedRange, setRequestedRange] = useState(range);
    const [requestedGroup, setRequestedGroup] = useState(group);
    const [ids, setIds] = useState<(number | null)[]>(
        series.length > 0 ? series.map(({ id }) => id) : NO_CHOICES,
    );

    return (
        <FilterForm
            query={{
                ...requestedRange,
                group: requestedGroup,
                ids: ids.map((id) => id ?? ''),
            }}
            buttonOnOwnLine
        >
            <RangeFields
                value={requestedRange}
                onChange={setRequestedRange}
                limits={limits}
                errors={filterErrors}
            />

            <FormField
                id="group"
                label={t('Compare')}
                error={filterErrors.group}
                className="lg:w-40"
            >
                {(control) => (
                    <GroupSelect
                        {...control}
                        value={requestedGroup}
                        onChange={(value) => {
                            setRequestedGroup(value);
                            setIds(NO_CHOICES);
                        }}
                    />
                )}
            </FormField>

            <fieldset className="grid basis-full gap-2">
                <div className="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end">
                    {ids.map((id, position) => (
                        <div key={position} className="flex items-end gap-1">
                            <FormField
                                id={`choice-${position}`}
                                label={`${t(branchGroupLabels[requestedGroup])} ${position + 1}`}
                                className="flex-1 sm:w-60 sm:flex-none"
                            >
                                {(control) => (
                                    <GroupRecordSelect
                                        {...control}
                                        value={id}
                                        onChange={(value) =>
                                            setIds(ids.with(position, value))
                                        }
                                        records={options[requestedGroup].filter(
                                            (record) =>
                                                record.id === id ||
                                                !ids.includes(record.id),
                                        )}
                                    />
                                )}
                            </FormField>
                            {ids.length > MIN_CHOICES && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('Remove choice :number', {
                                        number: position + 1,
                                    })}
                                    onClick={() =>
                                        setIds(ids.toSpliced(position, 1))
                                    }
                                >
                                    <X />
                                </Button>
                            )}
                        </div>
                    ))}
                    {ids.length < MAX_CHOICES && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setIds([...ids, null])}
                        >
                            <Plus />
                            {t('Add')}
                        </Button>
                    )}
                </div>
                <InputError message={filterErrors.ids} />
            </fieldset>
        </FilterForm>
    );
}

function CompareCharts({
    series,
    group,
    unit,
    lastPeriod,
}: {
    series: ComparedFigures[];
    group: BranchGroup;
    unit: PeriodUnit;
    lastPeriod: string;
}) {
    const { t, formatMoney, formatMoneyShort, formatNumber, formatPeriod } =
        useTranslation();
    const periods = series[0].figures.periods.map(({ period }) => period);
    const names = series.map(({ name }) => name);
    const breakdownSeries = series.map(({ name, figures }) => ({
        label: name,
        figures,
    }));

    const money = (amount: string | null) =>
        amount === null ? '-' : formatMoney(amount);
    const chartSeries = (value: (period: PeriodFigures) => number | null) =>
        series.map(({ name, figures }) => ({
            label: name,
            values: figures.periods.map(value),
        }));
    const table = (
        caption: string,
        value: (period: PeriodFigures, figures: AnalysisFigures) => string,
        total?: (figures: AnalysisFigures) => string,
    ) => (
        <FigureTable
            caption={caption}
            headers={[t('Period'), ...names]}
            rows={periods.map((period, position) => ({
                label: formatPeriod(period),
                values: series.map(({ figures }) =>
                    value(figures.periods[position], figures),
                ),
            }))}
            total={
                total && {
                    label: t('Total'),
                    values: series.map(({ figures }) => total(figures)),
                }
            }
        />
    );

    return (
        <div className="grid gap-6 print:block">
            <ChartCard
                title={t('Revenue')}
                chart={
                    <TrendChart
                        periods={periods}
                        series={chartSeries(({ total }) => toNumber(total))}
                        format={formatMoney}
                        formatAxis={formatMoneyShort}
                    />
                }
                table={table(
                    t('Revenue'),
                    ({ total }) => money(total),
                    ({ totals }) => money(totals.total),
                )}
            />
            <ChartCard
                title={t('Royalty')}
                chart={
                    <TrendChart
                        periods={periods}
                        series={chartSeries(({ royalty }) => toNumber(royalty))}
                        format={formatMoney}
                        formatAxis={formatMoneyShort}
                    />
                }
                table={table(
                    t('Royalty'),
                    ({ royalty }) => money(royalty),
                    ({ totals }) => money(totals.royalty),
                )}
            />
            <ChartCard
                title={t('Active students')}
                chart={
                    <TrendChart
                        periods={periods}
                        series={chartSeries(({ active }) => active)}
                        format={formatNumber}
                        formatAxis={formatNumber}
                    />
                }
                table={table(t('Active students'), ({ active }) =>
                    active === null ? '-' : formatNumber(active),
                )}
            />
            <BreakdownCard
                title={t('Students per subject')}
                rowHeader={t('Subject')}
                kind="subjects"
                series={breakdownSeries}
                chartPeriod={lastPeriod}
            />
            <BreakdownCard
                title={t('Students per education level')}
                rowHeader={t('Education level')}
                kind="education_levels"
                series={breakdownSeries}
                chartPeriod={lastPeriod}
            />
            {unit === 'year' && (
                <ChartCard
                    title={t('Approved monthly reports')}
                    table={table(
                        t('Approved monthly reports'),
                        ({ reports, expected_reports }) =>
                            t(':count of :total', {
                                count: formatNumber(reports),
                                total: formatNumber(expected_reports),
                            }),
                    )}
                />
            )}
            {group !== 'branch' && (
                <ChartCard
                    title={t('Branches reported')}
                    table={table(
                        t('Branches reported'),
                        ({ branches }, figures) =>
                            t(':count of :total', {
                                count: formatNumber(branches),
                                total: formatNumber(figures.branches),
                            }),
                    )}
                />
            )}
        </div>
    );
}

export default function Compare(props: Props) {
    const { t } = useTranslation();
    const { range, group, filterErrors, series } = props;
    const lastPeriod = lastReportedPeriod(series.map(({ figures }) => figures));
    const hasErrors = Object.keys(filterErrors).length > 0;

    return (
        <>
            <Head title={t('Compare')} />

            <div className="px-4 py-6">
                <PrintableHeading
                    title={t('Compare')}
                    description={t('Approved numbers of active branches')}
                />

                <CompareFilter {...props} />

                {series.length === 0 && !hasErrors && (
                    <EmptyFigures>
                        {t(
                            'Choose two to four branches, regions or sub-regions to compare them.',
                        )}
                    </EmptyFigures>
                )}
                {series.length > 0 && (
                    <p className="mb-4 font-medium">
                        {series.map(({ name }) => name).join(' / ')}
                        {', '}
                        <RangeText range={range} />
                    </p>
                )}
                {series.length > 0 && !lastPeriod && (
                    <EmptyFigures>
                        {t('There are no approved reports in this period.')}
                    </EmptyFigures>
                )}
                {lastPeriod && (
                    <CompareCharts
                        series={series}
                        group={group}
                        unit={range.unit}
                        lastPeriod={lastPeriod}
                    />
                )}
            </div>
        </>
    );
}

Compare.layout = {
    breadcrumbs: [
        {
            title: translatable('Compare'),
            href: index(),
        },
    ],
};
