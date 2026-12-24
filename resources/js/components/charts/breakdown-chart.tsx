import {
    Bar,
    BarChart,
    CartesianGrid,
    LabelList,
    XAxis,
    YAxis,
} from 'recharts';
import type { ChartSeries } from '@/components/charts/series';
import {
    ChartLegend,
    ChartValues,
    seriesColor,
    AXIS_TEXT,
} from '@/components/charts/series';
import { ChartContainer, ChartTooltip } from '@/components/ui/chart';
import { useTranslation } from '@/hooks/use-translation';

const BAR_HEIGHT = 16;
const MAX_NAME_LENGTH = 20;

type Props = {
    names: string[];
    series: ChartSeries[];
};

function shorten(name: string): string {
    return name.length > MAX_NAME_LENGTH
        ? `${name.slice(0, MAX_NAME_LENGTH - 1)}…`
        : name;
}

/** Horizontal bars, one group per name. */
export default function BreakdownChart({ names, series }: Props) {
    const { formatNumber } = useTranslation();
    const rows = names.map((name, position) => ({
        position,
        name,
        values: series.map(({ values }) => values[position]),
    }));
    const height = rows.length * (series.length * (BAR_HEIGHT + 2) + 10) + 40;

    return (
        <>
            <ChartLegend labels={series.map(({ label }) => label)} />
            <ChartContainer
                config={{}}
                className="aspect-auto w-full"
                style={{ height }}
            >
                <BarChart
                    data={rows}
                    layout="vertical"
                    margin={{ right: 48 }}
                    barGap={2}
                >
                    <CartesianGrid horizontal={false} />
                    <XAxis
                        type="number"
                        tickFormatter={formatNumber}
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                        allowDecimals={false}
                    />
                    <YAxis
                        type="category"
                        dataKey="position"
                        width="auto"
                        interval={0}
                        tickFormatter={(position: number) =>
                            shorten(names[position] ?? '')
                        }
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                    />
                    <ChartTooltip
                        content={({ active, label }) => {
                            const row = rows[Number(label)];

                            return active && row ? (
                                <ChartValues
                                    title={row.name}
                                    rows={series.map((bar, index) => {
                                        const value = row.values[index];

                                        return {
                                            label: bar.label,
                                            color: seriesColor(index),
                                            value:
                                                value === null
                                                    ? '-'
                                                    : formatNumber(value),
                                        };
                                    })}
                                />
                            ) : null;
                        }}
                    />
                    {series.map((bar, index) => (
                        <Bar
                            key={index}
                            name={bar.label}
                            dataKey={({ values }: (typeof rows)[number]) =>
                                values[index]
                            }
                            fill={seriesColor(index)}
                            maxBarSize={BAR_HEIGHT}
                            radius={[0, 4, 4, 0]}
                            isAnimationActive={false}
                        >
                            <LabelList
                                position="right"
                                fill="var(--foreground)"
                                formatter={(value) =>
                                    typeof value === 'number'
                                        ? formatNumber(value)
                                        : ''
                                }
                            />
                        </Bar>
                    ))}
                </BarChart>
            </ChartContainer>
        </>
    );
}
