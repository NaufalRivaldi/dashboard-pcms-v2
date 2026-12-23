import type { ReactNode } from 'react';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type TableState = {
    search: string;
    sort: string;
    filter: Record<string, string>;
    per_page: number;
};

export type Column<T> = {
    key: string;
    header: string;
    sortable?: boolean;
    className?: string;
    cell: (row: T) => ReactNode;
};

export type TableFilter = {
    key: string;
    label: string;
    options: { value: string; label: string }[];
};
