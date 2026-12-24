import { Head } from '@inertiajs/react';
import { useState } from 'react';
import BreakdownChart from '@/components/charts/breakdown-chart';
import ChartCard from '@/components/charts/chart-card';
import RevenueChart from '@/components/charts/revenue-chart';
import FormField from '@/components/form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import EmptyFigures from '@/pages/analysis/empty-figures';
import FigureTable from '@/pages/analysis/figure-table';
import FilterForm from '@/pages/analysis/filter-form';
import PrintableHeading from '@/pages/analysis/printable-heading';
import {
    convertRange,
    PeriodField,
    UnitField,
} from '@/pages/analysis/range-fields';
import { index } from '@/routes/rankings';
import type {
    AnalysisLimits,
    BreakdownRow,
    FilterErrors,
    PeriodUnit,
    Ranking,
    RankingOrder,
} from '@/types';

type Props = {
    order: RankingOrder;
    period: { unit: PeriodUnit; value: string };
    filterErrors: FilterErrors;
    ranking: Ranking | null;
    limits: AnalysisLimits;
};

const orderLabels: Record<RankingOrder, string> = {
    top: translatable('Top 5'),
    bottom: translatable('Bottom 5'),
};

function RankingFilter({
    order,
    period,
    filterErrors,
    limits,
}: Omit<Props, 'ranking'>) {
    const { t } = useTranslation();
    const [requestedOrder, setRequestedOrder] = useState(order);
    const [{ unit, value }, setRequestedPeriod] = useState(period);

    return (
        <FilterForm query={{ order: requestedOrder, unit, period: value }}>
            <FormField
                id="order"
                label={t('Show')}
                error={filterErrors.order}
                className="lg:w-36"
            >
                {(control) => (
                    <Select
                        value={requestedOrder}
                        onValueChange={(selected) =>
                            setRequestedOrder(selected as RankingOrder)
                        }
                    >
                        <SelectTrigger {...control} className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {Object.entries(orderLabels).map(([key, label]) => (
                                <SelectItem key={key} value={key}>
                                    {t(label)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </FormField>
            <UnitField
                value={unit}
                onChange={(selected) =>
                    setRequestedPeriod({
                        unit: selected,
                        value: convertRange(
                            { to: value },
                            selected,
                            limits.latest,
                        ).to,
                    })
                }
                error={filterErrors.unit}
            />
            <PeriodField
                id="period"
                label={t('Period')}
                value={value}
                onChange={(selected) =>
                    setRequestedPeriod({ unit, value: selected })
                }
                limits={limits}
                error={filterErrors.period}
            />
        </FilterForm>
    );
}

function RankingCharts({ ranking }: { ranking: Ranking }) {
    const { t, formatMoney, formatNumber } = useTranslation();
    const { revenue, students, subjects, education_levels } = ranking;
    const nameOf = ({ code, name }: { code: string; name: string }) =>
        `${code} - ${name}`;

    const breakdown = (
        title: string,
        rowHeader: string,
        rows: BreakdownRow[],
    ) => (
        <ChartCard
            title={title}
            description={t('Of the branches ranked by active students')}
            table={
                <FigureTable
                    caption={title}
                    headers={[rowHeader, ...students.map(({ code }) => code)]}
                    rows={rows.map(({ name, counts }) => ({
                        label: name,
                        values: students.map(({ code }) =>
                            formatNumber(counts[code] ?? 0),
                        ),
                    }))}
                />
            }
        />
    );

    return (
        <div className="grid gap-6 print:block">
            <ChartCard
                title={t('Revenue')}
                chart={
                    <RevenueChart
                        items={revenue.map((entry) => ({
                            ...entry,
                            key: entry.code,
                            label: nameOf(entry),
                            shortLabel: entry.code,
                        }))}
                    />
                }
                table={
                    <FigureTable
                        caption={t('Revenue')}
                        headers={[
                            t('Branch'),
                            t('Approved months'),
                            t('Registration'),
                            t('Course'),
                            t('Total'),
                            t('Royalty'),
                        ]}
                        rows={revenue.map((entry) => ({
                            label: nameOf(entry),
                            values: [
                                formatNumber(entry.months),
                                formatMoney(entry.registration),
                                formatMoney(entry.course),
                                formatMoney(entry.total),
                                formatMoney(entry.royalty),
                            ],
                        }))}
                    />
                }
            />
            <ChartCard
                title={t('Active students')}
                chart={
                    <BreakdownChart
                        names={students.map(nameOf)}
                        series={[
                            {
                                label: t('Active students'),
                                values: students.map(({ active }) => active),
                            },
                        ]}
                    />
                }
                table={
                    <FigureTable
                        caption={t('Active students')}
                        headers={[
                            t('Branch'),
                            t('Approved months'),
                            t('Active'),
                            t('New students'),
                            t('Leaving students'),
                            t('Students on leave'),
                        ]}
                        rows={students.map((entry) => ({
                            label: nameOf(entry),
                            values: [
                                entry.months,
                                entry.active,
                                entry.new,
                                entry.leaving,
                                entry.on_leave,
                            ].map((value) => formatNumber(value)),
                        }))}
                    />
                }
            />
            {breakdown(t('Students per subject'), t('Subject'), subjects)}
            {breakdown(
                t('Students per education level'),
                t('Education level'),
                education_levels,
            )}
        </div>
    );
}

export default function Rankings({ ranking, ...filter }: Props) {
    const { t, formatNumber, formatPeriod } = useTranslation();
    const { order, period } = filter;

    return (
        <>
            <Head title={t('Rankings')} />

            <div className="px-4 py-6">
                <PrintableHeading
                    title={t('Rankings')}
                    description={t(
                        'Only branches with an approved report in the period take part',
                    )}
                />

                <RankingFilter {...filter} />

                {ranking && ranking.participants > 0 && (
                    <>
                        <p className="mb-4 font-medium">
                            {t(orderLabels[order])}
                            {', '}
                            {formatPeriod(period.value)}
                            {'. '}
                            {t('Branches taking part: :count', {
                                count: formatNumber(ranking.participants),
                            })}
                        </p>
                        <RankingCharts ranking={ranking} />
                    </>
                )}
                {ranking?.participants === 0 && (
                    <EmptyFigures>
                        {t('There are no approved reports in this period.')}
                    </EmptyFigures>
                )}
            </div>
        </>
    );
}

Rankings.layout = {
    breadcrumbs: [
        {
            title: translatable('Rankings'),
            href: index(),
        },
    ],
};
