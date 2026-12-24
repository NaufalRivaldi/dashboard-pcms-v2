import BreakdownChart from '@/components/charts/breakdown-chart';
import ChartCard from '@/components/charts/chart-card';
import type { ChartSeries } from '@/components/charts/series';
import { useTranslation } from '@/hooks/use-translation';
import FigureTable from '@/pages/analysis/figure-table';
import type { BreakdownRow } from '@/types';

type Props = {
    title: string;
    rowHeader: string;
    rows: BreakdownRow[];
    /** The periods in the table. The chart shows one of them. */
    periods: string[];
    chartPeriod: string;
    seriesLabel: string;
};

/** Students per subject or education level: one period as bars, all periods as a table. */
export default function BreakdownCard({
    title,
    rowHeader,
    rows,
    periods,
    chartPeriod,
    seriesLabel,
}: Props) {
    const { formatNumber, formatPeriod, formatPeriodShort } = useTranslation();
    const series: ChartSeries[] = [
        {
            label: seriesLabel,
            values: rows.map(({ counts }) => counts[chartPeriod] ?? 0),
        },
    ];

    return (
        <ChartCard
            title={title}
            description={formatPeriod(chartPeriod)}
            chart={
                <BreakdownChart
                    names={rows.map(({ name }) => name)}
                    series={series}
                />
            }
            table={
                <FigureTable
                    caption={title}
                    headers={[rowHeader, ...periods.map(formatPeriodShort)]}
                    rows={rows.map(({ name, counts }) => ({
                        label: name,
                        values: periods.map((period) => {
                            const count = counts[period];

                            return count === null || count === undefined
                                ? '-'
                                : formatNumber(count);
                        }),
                    }))}
                />
            }
        />
    );
}
