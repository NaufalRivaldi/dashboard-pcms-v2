import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';
import type { MouseEvent, ReactNode } from 'react';
import DataTablePagination from '@/components/data-table/data-table-pagination';
import DataTableToolbar from '@/components/data-table/data-table-toolbar';
import { useTableQuery } from '@/components/data-table/use-table-query';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { Column, Paginated, TableFilter, TableState } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

type SortDirection = 'ascending' | 'descending' | 'none';

const sortIcons = {
    ascending: ArrowUp,
    descending: ArrowDown,
    none: ChevronsUpDown,
};

function sortDirection(sort: string, key: string): SortDirection {
    if (sort === key) {
        return 'ascending';
    }

    return sort === `-${key}` ? 'descending' : 'none';
}

function SortButton({
    direction,
    onClick,
    children,
}: {
    direction: SortDirection;
    onClick: () => void;
    children: ReactNode;
}) {
    const Icon = sortIcons[direction];

    return (
        <button
            type="button"
            onClick={onClick}
            className="-mx-1 inline-flex cursor-pointer items-center gap-1 rounded-sm px-1 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
            {children}
            <Icon
                className={cn(
                    'size-3.5',
                    direction === 'none' && 'text-muted-foreground/60',
                )}
                aria-hidden="true"
            />
        </button>
    );
}

/** Links and buttons in a row keep their own click, and selecting text to copy it opens nothing. */
function openRow(event: MouseEvent, route: RouteDefinition<'get'>) {
    const isOnControl =
        event.target instanceof Element &&
        event.target.closest('a, button') !== null;

    if (isOnControl || window.getSelection()?.toString()) {
        return;
    }

    if (event.metaKey || event.ctrlKey) {
        window.open(route.url, '_blank', 'noopener');
    } else {
        router.visit(route);
    }
}

type Props<T> = {
    rows: Paginated<T>;
    state: TableState;
    columns: Column<T>[];
    filters?: TableFilter[];
    searchPlaceholder: string;
    emptyMessage: string;
    actions?: ReactNode;
    /** Other choices in the address, which stay when the table changes. */
    pageQuery?: Record<string, string>;
    /** The page a click on a row opens. One cell must also link to it, for the keyboard. */
    rowRoute?: (row: T) => RouteDefinition<'get'>;
};

/** Labels are English keys marked with translatable(); the table translates them. */
export default function DataTable<T extends { id: number }>({
    rows,
    state,
    columns,
    filters = [],
    searchPlaceholder,
    emptyMessage,
    actions,
    pageQuery,
    rowRoute,
}: Props<T>) {
    const { t } = useTranslation();
    const { update, isLoading } = useTableQuery(state, pageQuery);

    return (
        <div className="flex flex-col gap-4">
            <DataTableToolbar
                state={state}
                filters={filters}
                searchPlaceholder={searchPlaceholder}
                actions={actions}
                onChange={update}
            />

            <div className="overflow-hidden rounded-lg border">
                <Table aria-busy={isLoading}>
                    <TableHeader>
                        <TableRow>
                            {columns.map(
                                ({ key, header, sortable, className }) => {
                                    const direction = sortDirection(
                                        state.sort,
                                        key,
                                    );

                                    return (
                                        <TableHead
                                            key={key}
                                            className={cn('sm:px-4', className)}
                                            aria-sort={
                                                sortable ? direction : undefined
                                            }
                                        >
                                            {sortable ? (
                                                <SortButton
                                                    direction={direction}
                                                    onClick={() =>
                                                        update({
                                                            sort:
                                                                direction ===
                                                                'ascending'
                                                                    ? `-${key}`
                                                                    : key,
                                                        })
                                                    }
                                                >
                                                    {t(header)}
                                                </SortButton>
                                            ) : (
                                                t(header)
                                            )}
                                        </TableHead>
                                    );
                                },
                            )}
                        </TableRow>
                    </TableHeader>
                    <TableBody
                        className={cn(
                            'transition-opacity',
                            isLoading && 'opacity-50',
                        )}
                    >
                        {rows.data.map((row) => (
                            <TableRow
                                key={row.id}
                                className={cn(rowRoute && 'cursor-pointer')}
                                onClick={
                                    rowRoute &&
                                    ((event) => openRow(event, rowRoute(row)))
                                }
                            >
                                {columns.map(({ key, className, cell }) => (
                                    <TableCell
                                        key={key}
                                        className={cn('sm:px-4', className)}
                                    >
                                        {cell(row)}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                        {rows.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={columns.length}
                                    className="h-24 text-center whitespace-normal text-muted-foreground"
                                >
                                    {t(emptyMessage)}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataTablePagination
                rows={rows}
                onPageChange={(page) => update({ page })}
                onPageSizeChange={(pageSize) => update({ per_page: pageSize })}
            />
        </div>
    );
}
