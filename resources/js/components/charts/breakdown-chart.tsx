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
const BAR_GAP = 2;
const GROUP_GAP = 10;
const AXIS_HEIGHT = 40;
const MAX_NAME_LENGTH = 20;
const LETTER_WIDTH = 8;
const NAME_MARGIN = 20;
const MAX_NAME_WIDTH = 140;

/** A higher chart does not fit on a sheet of paper, so it continues in a next one. */
const MAX_HEIGHT = 560;

type Props = {
    names: string[];
    series: ChartSeries[];
};

function shorten(name: string): string {
    return name.length > MAX_NAME_LENGTH
        ? `${name.slice(0, MAX_NAME_LENGTH - 1)}…`
        : name;
}

/** Round numbers from zero to at least the highest value. */
function axisTicks(highest: number): number[] {
    const roughStep = Math.max(highest / 4, 1);
    const magnitude = 10 ** Math.floor(Math.log10(roughStep));
    const step =
        magnitude *
        ([1, 2, 5].find((factor) => factor * magnitude >= roughStep) ?? 10);

    return Array.from(
        { length: Math.max(1, Math.ceil(highest / step)) + 1 },
        (_, index) => index * step,
    );
}

/** Horizontal bars, one group per name. */
export default function BreakdownChart({ names, series }: Props) {
    const { formatNumber } = useTranslation();
    const rows = names.map((name, position) => ({
        position,
        name,
        values: series.map(({ values }) => values[position]),
    }));
    const groupHeight = series.length * (BAR_HEIGHT + BAR_GAP) + GROUP_GAP;
    const groupsPerChart = Math.floor((MAX_HEIGHT - AXIS_HEIGHT) / groupHeight);
    const parts = Array.from(
        { length: Math.ceil(rows.length / groupsPerChart) },
        (_, part) =>
            rows.slice(part * groupsPerChart, (part + 1) * groupsPerChart),
    );

    const ticks = axisTicks(
        Math.max(0, ...rows.flatMap(({ values }) => values.map(Number))),
    );
    const nameWidth = Math.min(
        MAX_NAME_WIDTH,
        Math.max(0, ...names.map((name) => shorten(name).length)) *
            LETTER_WIDTH +
            NAME_MARGIN,
    );

    return (
        <>
            <ChartLegend labels={series.map(({ label }) => label)} />
            {parts.map((part, index) => (
                <ChartContainer
                    key={index}
                    config={{}}
                    className="aspect-auto w-full"
                    style={{ height: part.length * groupHeight + AXIS_HEIGHT }}
                >
                    <BarChart
                        data={part}
                        layout="vertical"
                        margin={{ right: 48 }}
                        barGap={BAR_GAP}
                    >
                        <CartesianGrid horizontal={false} />
                        <XAxis
                            type="number"
                            domain={[0, ticks.at(-1) ?? 0]}
                            ticks={ticks}
                            tickFormatter={formatNumber}
                            tickLine={false}
                            axisLine={false}
                            tick={AXIS_TEXT}
                            allowDecimals={false}
                        />
                        <YAxis
                            type="category"
                            dataKey="position"
                            width={nameWidth}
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
                                        rows={series.map((bar, position) => {
                                            const value = row.values[position];

                                            return {
                                                label: bar.label,
                                                color: seriesColor(position),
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
                        {series.map((bar, position) => (
                            <Bar
                                key={position}
                                name={bar.label}
                                dataKey={({ values }: (typeof rows)[number]) =>
                                    values[position]
                                }
                                fill={seriesColor(position)}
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
            ))}
        </>
    );
}
