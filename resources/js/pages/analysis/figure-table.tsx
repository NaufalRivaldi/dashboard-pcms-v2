import { cn } from '@/lib/utils';

const MAX_PRINTED_COLUMNS = 12;

/** Tables up to this size are not spread over two sheets of paper. */
const MAX_ROWS_KEPT_TOGETHER = 14;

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
        <tr className={cn('border-t print:break-inside-avoid', className)}>
            <th
                scope="row"
                className="sticky left-0 min-w-36 bg-card px-3 py-2 text-left font-medium print:static print:py-1"
            >
                {row.label}
            </th>
            {row.values.map((value, index) => (
                <td
                    key={index}
                    className="px-3 py-2 text-right whitespace-nowrap tabular-nums print:py-1"
                >
                    {value}
                </td>
            ))}
        </tr>
    );
}

function Table({ headers, rows, total }: Omit<Props, 'caption'>) {
    return (
        <table className="w-full text-sm print:text-xs">
            <thead className="sticky top-0 z-10 bg-card shadow-[0_1px_0_var(--border)] print:static print:shadow-none">
                <tr>
                    {headers.map((header, index) => (
                        <th
                            key={index}
                            scope="col"
                            className={cn(
                                'bg-card px-3 py-2 font-medium text-muted-foreground print:py-1',
                                index === 0
                                    ? 'sticky left-0 text-left print:static'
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
                <tfoot className="print:table-row-group">
                    <Row row={total} className="font-semibold" />
                </tfoot>
            )}
        </table>
    );
}

/** The columns of a wide table in groups that fit on paper, each with the labels of the rows. */
function splitColumns({ headers, rows, total }: Omit<Props, 'caption'>) {
    const [labelHeader, ...valueHeaders] = headers;
    const groups = Math.ceil(valueHeaders.length / MAX_PRINTED_COLUMNS);

    return Array.from({ length: groups }, (_, group) => {
        const start = group * MAX_PRINTED_COLUMNS;
        const slice = <T,>(values: T[]) =>
            values.slice(start, start + MAX_PRINTED_COLUMNS);
        const part = (row: FigureRow) => ({
            ...row,
            values: slice(row.values),
        });

        return {
            headers: [labelHeader, ...slice(valueHeaders)],
            rows: rows.map(part),
            total: total && part(total),
        };
    });
}

export default function FigureTable({ caption, ...table }: Props) {
    const isWide = table.headers.length - 1 > MAX_PRINTED_COLUMNS;
    const staysTogether =
        table.rows.length <= MAX_ROWS_KEPT_TOGETHER &&
        'print:break-inside-avoid';

    return (
        <>
            <div
                className={cn(
                    'max-h-140 overflow-auto rounded-lg border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 print:max-h-none print:overflow-visible',
                    staysTogether,
                    isWide && 'print:hidden',
                )}
                role="region"
                aria-label={caption}
                tabIndex={0}
            >
                <Table {...table} />
            </div>
            {isWide && (
                <div className="hidden print:block">
                    {splitColumns(table).map((part, index) => (
                        <div
                            key={index}
                            className={cn(
                                'mb-6 rounded-lg border',
                                staysTogether,
                            )}
                        >
                            <Table {...part} />
                        </div>
                    ))}
                </div>
            )}
        </>
    );
}
