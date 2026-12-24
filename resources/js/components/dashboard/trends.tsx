import ChartCard from '@/components/charts/chart-card';
import RevenueChart from '@/components/charts/revenue-chart';
import TrendChart from '@/components/charts/trend-chart';
import { useTranslation } from '@/hooks/use-translation';
import FigureTable from '@/pages/analysis/figure-table';
import type { PeriodFigures } from '@/types';

type NumbersProps = {
    title: string;
    trend: PeriodFigures[];
    value: (month: PeriodFigures) => string;
};

function Numbers({ title, trend, value }: NumbersProps) {
    const { t, formatNumber, formatPeriod } = useTranslation();

    return (
        <details className="min-w-0 text-sm">
            <summary className="cursor-pointer font-medium">
                {t('Show the numbers')}
            </summary>
            <div className="mt-3">
                <FigureTable
                    caption={title}
                    headers={[t('Period'), title, t('Approved reports')]}
                    rows={trend.map((month) => ({
                        label: formatPeriod(month.period),
                        values: [
                            value(month),
                            t(':count of :total', {
                                count: formatNumber(month.reports),
                                total: formatNumber(month.expected_reports),
                            }),
                        ],
                    }))}
                />
            </div>
        </details>
    );
}

/** The last twelve months. */
export default function Trends({ trend }: { trend: PeriodFigures[] }) {
    const { t, formatMoney, formatNumber, formatPeriod, formatPeriodShort } =
        useTranslation();
    const isIncomplete = trend.some(
        ({ reports, expected_reports }) =>
            expected_reports > 1 && reports < expected_reports,
    );
    const description = isIncomplete
        ? t(
              'Months in which not every branch has an approved report look lower.',
          )
        : undefined;

    return (
        <section
            aria-label={t('Last twelve months')}
            className="grid grid-cols-1 items-start gap-6 xl:grid-cols-2"
        >
            <ChartCard
                title={t('Revenue')}
                description={description}
                chart={
                    <RevenueChart
                        items={trend.map((month) => ({
                            ...month,
                            key: month.period,
                            label: formatPeriod(month.period),
                            shortLabel: formatPeriodShort(month.period),
                        }))}
                    />
                }
                table={
                    <Numbers
                        title={t('Revenue')}
                        trend={trend}
                        value={({ total }) =>
                            total === null ? '-' : formatMoney(total)
                        }
                    />
                }
            />
            <ChartCard
                title={t('Active students')}
                description={description}
                chart={
                    <TrendChart
                        periods={trend.map(({ period }) => period)}
                        series={[
                            {
                                label: t('Active students'),
                                values: trend.map(({ active }) => active),
                            },
                        ]}
                        format={formatNumber}
                        formatAxis={formatNumber}
                    />
                }
                table={
                    <Numbers
                        title={t('Active students')}
                        trend={trend}
                        value={({ active }) =>
                            active === null ? '-' : formatNumber(active)
                        }
                    />
                }
            />
        </section>
    );
}
