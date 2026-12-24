import { CartesianGrid, Line, LineChart, XAxis, YAxis } from 'recharts';
import type { ChartSeries } from '@/components/charts/series';
import {
    ChartLegend,
    ChartValues,
    SeriesMarker,
    seriesColor,
    AXIS_TEXT,
} from '@/components/charts/series';
import { ChartContainer, ChartTooltip } from '@/components/ui/chart';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    periods: string[];
    series: ChartSeries[];
    format: (value: number) => string;
    formatAxis: (value: number) => string;
};

/** One line per series. A period without reports is a gap. */
export default function TrendChart({
    periods,
    series,
    format,
    formatAxis,
}: Props) {
    const { formatPeriod, formatPeriodShort } = useTranslation();
    const points = periods.map((period, position) => ({
        period,
        values: series.map(({ values }) => values[position]),
    }));

    return (
        <>
            <ChartLegend labels={series.map(({ label }) => label)} />
            <ChartContainer config={{}} className="aspect-auto h-72 w-full">
                <LineChart data={points} margin={{ top: 8, right: 16 }}>
                    <CartesianGrid vertical={false} />
                    <XAxis
                        dataKey="period"
                        tickFormatter={formatPeriodShort}
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                        tickMargin={8}
                        minTickGap={16}
                    />
                    <YAxis
                        width="auto"
                        tickFormatter={formatAxis}
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                        allowDecimals={false}
                    />
                    <ChartTooltip
                        content={({ active, label }) => {
                            const point = points.find(
                                ({ period }) => period === label,
                            );

                            return active && point ? (
                                <ChartValues
                                    title={formatPeriod(point.period)}
                                    rows={series.map((line, index) => {
                                        const value = point.values[index];

                                        return {
                                            label: line.label,
                                            color: seriesColor(index),
                                            value:
                                                value === null
                                                    ? '-'
                                                    : format(value),
                                        };
                                    })}
                                />
                            ) : null;
                        }}
                    />
                    {series.map((line, index) => (
                        <Line
                            key={index}
                            name={line.label}
                            dataKey={({ values }: (typeof points)[number]) =>
                                values[index]
                            }
                            stroke={seriesColor(index)}
                            strokeWidth={2}
                            dot={({ key, cx, cy }) => (
                                <SeriesMarker
                                    key={key}
                                    index={index}
                                    cx={cx}
                                    cy={cy}
                                />
                            )}
                            isAnimationActive={false}
                        />
                    ))}
                </LineChart>
            </ChartContainer>
        </>
    );
}
