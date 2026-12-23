import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { TableState } from '@/types';

export const DEFAULT_PAGE_SIZE = 10;

type TableChanges = Partial<TableState> & { page?: number };

type UseTableQueryReturn = {
    update: (changes: TableChanges) => void;
    isLoading: boolean;
};

export function useTableQuery(state: TableState): UseTableQueryReturn {
    const { url } = usePage();
    const [isLoading, setIsLoading] = useState(false);
    const latestVisit = useRef(0);

    // Holds what was last asked for, so quick successive changes do not undo each other.
    const requested = useRef(state);

    useEffect(() => {
        requested.current = state;
    }, [state]);

    const update = useCallback(
        ({ page = 1, ...changes }: TableChanges) => {
            requested.current = { ...requested.current, ...changes };

            const { pathname, searchParams } = new URL(
                url,
                window.location.origin,
            );
            const { search, sort, filter, per_page } = requested.current;
            const isSorted =
                changes.sort !== undefined || searchParams.has('sort');
            const activeFilters = Object.fromEntries(
                Object.entries(filter).filter(([, value]) => value !== ''),
            );
            const visit = ++latestVisit.current;

            router.get(
                pathname,
                {
                    ...(search && { search }),
                    ...(isSorted && { sort }),
                    ...(Object.keys(activeFilters).length > 0 && {
                        filter: activeFilters,
                    }),
                    ...(per_page !== DEFAULT_PAGE_SIZE && { per_page }),
                    ...(page > 1 && { page }),
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    onStart: () => setIsLoading(true),
                    onFinish: () => {
                        if (visit === latestVisit.current) {
                            setIsLoading(false);
                        }
                    },
                },
            );
        },
        [url],
    );

    return { update, isLoading };
}
