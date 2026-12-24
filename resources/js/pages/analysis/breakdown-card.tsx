import BreakdownChart from '@/components/charts/breakdown-chart';
import ChartCard from '@/components/charts/chart-card';
import { useTranslation } from '@/hooks/use-translation';
import { mergeRecords } from '@/lib/analysis';
import FigureTable from '@/pages/analysis/figure-table';
import type { AnalysisFigures } from '@/types';

type Kind = 'subjects' | 'education_levels';

type Props = {
    title: string;
    rowHeader: string;
    kind: Kind;
    series: { label: string; figures: AnalysisFigures }[];
    /** The chart shows this period. The table shows all of them. */
    chartPeriod: string;
};

/** Null when nothing was reported, zero when nobody was counted. */
function countOf(
    figures: AnalysisFigures,
    kind: Kind,
    id: number,
    period: string,
): number | null {
    const hasReports = figures.periods.some(
        (candidate) => candidate.period === period && candidate.branches > 0,
    );
    const row = figures[kind].find((candidate) => candidate.id === id);

    return hasReports ? (row?.counts[period] ?? 0) : null;
}

/** Students per subject or education level. */
export default function BreakdownCard({
    title,
    rowHeader,
    kind,
    series,
    chartPeriod,
}: Props) {
    const { formatNumber, formatPeriod, formatPeriodShort } = useTranslation();
    const periods = series[0].figures.periods.map(({ period }) => period);

    const rows = mergeRecords(series.map(({ figures }) => figures[kind])).map(
        (record) => ({
            ...record,
            values: series.map(({ figures }) =>
                countOf(figures, kind, record.id, chartPeriod),
            ),
        }),
    );

    if (kind === 'subjects') {
        const sum = (values: (number | null)[]) =>
            values.reduce<number>((total, value) => total + (value ?? 0), 0);

        rows.sort((first, second) => sum(second.values) - sum(first.values));
    }

    return (
        <ChartCard
            title={title}
            description={formatPeriod(chartPeriod)}
            chart={
                <BreakdownChart
                    names={rows.map(({ name }) => name)}
                    series={series.map(({ label }, index) => ({
                        label,
                        values: rows.map(({ values }) => values[index]),
                    }))}
                />
            }
            table={
                <FigureTable
                    caption={title}
                    headers={[rowHeader, ...periods.map(formatPeriodShort)]}
                    rows={rows.flatMap(({ id, name }) =>
                        series.map(({ label, figures }) => ({
                            label:
                                series.length > 1 ? `${name}, ${label}` : name,
                            values: periods.map((period) => {
                                const count = countOf(
                                    figures,
                                    kind,
                                    id,
                                    period,
                                );

                                return count === null
                                    ? '-'
                                    : formatNumber(count);
                            }),
                        })),
                    )}
                />
            }
        />
    );
}
