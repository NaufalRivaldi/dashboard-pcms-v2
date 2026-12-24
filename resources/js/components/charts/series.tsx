import type { ReactNode } from 'react';

export type ChartSeries = {
    label: string;
    values: (number | null)[];
};

export const AXIS_TEXT = { fill: 'var(--muted-foreground)' };

const COLORS = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
];

const MARKERS = [
    'M-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0Z',
    'M-3.5 -3.5h7v7h-7Z',
    'M0 -4.5L4.5 3.5H-4.5Z',
    'M0 -5L5 0L0 5L-5 0Z',
];

export function seriesColor(index: number): string {
    return COLORS[index % COLORS.length];
}

/** Every series has its own shape, so that colour is not the only difference. */
export function SeriesMarker({
    index,
    cx,
    cy,
}: {
    index: number;
    cx?: number;
    cy?: number | null;
}) {
    if (cx === undefined || typeof cy !== 'number' || Number.isNaN(cy)) {
        return null;
    }

    return (
        <path
            d={MARKERS[index % MARKERS.length]}
            transform={`translate(${cx} ${cy})`}
            fill={seriesColor(index)}
            stroke="var(--card)"
            strokeWidth={1.5}
        />
    );
}

export function ChartLegend({ labels }: { labels: string[] }) {
    if (labels.length < 2) {
        return null;
    }

    return (
        <ul className="mb-3 flex flex-wrap gap-x-4 gap-y-1 text-sm print:break-after-avoid">
            {labels.map((label, index) => (
                <li key={index} className="flex items-center gap-1.5">
                    <svg viewBox="-6 -6 12 12" className="size-3" aria-hidden>
                        <SeriesMarker index={index} cx={0} cy={0} />
                    </svg>
                    {label}
                </li>
            ))}
        </ul>
    );
}

/** Lists the values at the position of the pointer. */
export function ChartValues({
    title,
    rows,
}: {
    title: string;
    rows: { label: string; value: ReactNode; color?: string }[];
}) {
    return (
        <div className="grid min-w-32 gap-1.5 rounded-lg border bg-popover px-2.5 py-1.5 text-xs text-popover-foreground shadow-xl">
            <div className="font-medium">{title}</div>
            {rows.map(({ label, value, color }, index) => (
                <div key={index} className="flex items-center gap-2">
                    <span
                        className="h-0.5 w-3 shrink-0"
                        style={{ backgroundColor: color }}
                    />
                    <span className="text-muted-foreground">{label}</span>
                    <span className="ml-auto pl-2 font-medium tabular-nums">
                        {value}
                    </span>
                </div>
            ))}
        </div>
    );
}
