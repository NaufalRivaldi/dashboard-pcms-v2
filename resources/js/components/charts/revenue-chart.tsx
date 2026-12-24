import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    ChartLegend,
    ChartValues,
    seriesColor,
    AXIS_TEXT,
} from '@/components/charts/series';
import { ChartContainer, ChartTooltip } from '@/components/ui/chart';
import { useTranslation } from '@/hooks/use-translation';
import { toNumber } from '@/lib/analysis';

type RevenueItem = {
    /** Unique within the chart. */
    key: string;
    label: string;
    shortLabel: string;
    registration: string | null;
    course: string | null;
    total: string | null;
};

/** Registration and course revenue on top of each other. */
export default function RevenueChart({ items }: { items: RevenueItem[] }) {
    const { t, formatMoney, formatMoneyShort } = useTranslation();
    const labels = [t('Registration'), t('Course')];
    const itemOf = (key: unknown) => items.find((item) => item.key === key);

    return (
        <>
            <ChartLegend labels={labels} />
            <ChartContainer config={{}} className="aspect-auto h-72 w-full">
                <BarChart data={items} margin={{ top: 8, right: 16 }}>
                    <CartesianGrid vertical={false} />
                    <XAxis
                        dataKey="key"
                        tickFormatter={(key: string) =>
                            itemOf(key)?.shortLabel ?? ''
                        }
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                        tickMargin={8}
                        minTickGap={16}
                    />
                    <YAxis
                        width="auto"
                        tickFormatter={formatMoneyShort}
                        tickLine={false}
                        axisLine={false}
                        tick={AXIS_TEXT}
                    />
                    <ChartTooltip
                        content={({ active, label }) => {
                            const item = itemOf(label);

                            return active && item ? (
                                <ChartValues
                                    title={item.label}
                                    rows={[
                                        {
                                            label: labels[0],
                                            color: seriesColor(0),
                                            value:
                                                item.registration === null
                                                    ? '-'
                                                    : formatMoney(
                                                          item.registration,
                                                      ),
                                        },
                                        {
                                            label: labels[1],
                                            color: seriesColor(1),
                                            value:
                                                item.course === null
                                                    ? '-'
                                                    : formatMoney(item.course),
                                        },
                                        {
                                            label: t('Total'),
                                            value:
                                                item.total === null
                                                    ? '-'
                                                    : formatMoney(item.total),
                                        },
                                    ]}
                                />
                            ) : null;
                        }}
                    />
                    <Bar
                        name={labels[0]}
                        dataKey={(item: RevenueItem) =>
                            toNumber(item.registration)
                        }
                        stackId="revenue"
                        fill={seriesColor(0)}
                        stroke="var(--card)"
                        maxBarSize={24}
                        isAnimationActive={false}
                    />
                    <Bar
                        name={labels[1]}
                        dataKey={(item: RevenueItem) => toNumber(item.course)}
                        stackId="revenue"
                        fill={seriesColor(1)}
                        stroke="var(--card)"
                        maxBarSize={24}
                        radius={[4, 4, 0, 0]}
                        isAnimationActive={false}
                    />
                </BarChart>
            </ChartContainer>
        </>
    );
}
