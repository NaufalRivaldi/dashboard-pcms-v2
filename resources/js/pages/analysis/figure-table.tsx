import { cn } from '@/lib/utils';

type FigureRow = {
    label: string;
    values: string[];
};

type Props = {
    /** Names the table for screen readers. */
    caption: string;
    /** The first header belongs to the labels of the rows. */
    headers: string[];
    rows: FigureRow[];
    total?: FigureRow;
};

function Row({ row, className }: { row: FigureRow; className?: string }) {
    return (
        <tr className={cn('border-t', className)}>
            <th
                scope="row"
                className="sticky left-0 min-w-36 bg-card px-3 py-2 text-left font-medium"
            >
                {row.label}
            </th>
            {row.values.map((value, index) => (
                <td
                    key={index}
                    className="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                >
                    {value}
                </td>
            ))}
        </tr>
    );
}

export default function FigureTable({ caption, headers, rows, total }: Props) {
    return (
        <div
            className="max-h-140 overflow-auto rounded-lg border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 print:max-h-none print:overflow-visible"
            role="region"
            aria-label={caption}
            tabIndex={0}
        >
            <table className="w-full text-sm">
                <thead className="sticky top-0 z-10 bg-card shadow-[0_1px_0_var(--border)]">
                    <tr>
                        {headers.map((header, index) => (
                            <th
                                key={index}
                                scope="col"
                                className={cn(
                                    'bg-card px-3 py-2 font-medium text-muted-foreground',
                                    index === 0
                                        ? 'sticky left-0 text-left'
                                        : 'text-right whitespace-nowrap',
                                )}
                            >
                                {header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, index) => (
                        <Row key={index} row={row} />
                    ))}
                </tbody>
                {total && (
                    <tfoot>
                        <Row row={total} className="font-semibold" />
                    </tfoot>
                )}
            </table>
        </div>
    );
}
