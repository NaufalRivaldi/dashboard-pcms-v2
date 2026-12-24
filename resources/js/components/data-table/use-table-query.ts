import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { TableState } from '@/types';

export const DEFAULT_PAGE_SIZE = 10;

type TableChanges = Partial<TableState> & { page?: number };

type UseTableQueryReturn = {
    update: (changes: TableChanges) => void;
    isLoading: boolean;
};

export function useTableQuery(
    state: TableState,
    pageQuery?: Record<string, string>,
): UseTableQueryReturn {
    const { url } = usePage();
    const [isLoading, setIsLoading] = useState(false);
    const latestVisit = useRef(0);

    // Holds what was last asked for, so quick successive changes do not undo each other.
    const requested = useRef(state);
    const isSorted = useRef(false);

    useEffect(() => {
        requested.current = state;
        isSorted.current = new URL(
            url,
            window.location.origin,
        ).searchParams.has('sort');
    }, [state, url]);

    const update = useCallback(
        ({ page = 1, ...changes }: TableChanges) => {
            requested.current = { ...requested.current, ...changes };

            isSorted.current ||= changes.sort !== undefined;

            const { pathname } = new URL(url, window.location.origin);
            const { search, sort, filter, per_page } = requested.current;
            const activeFilters = Object.fromEntries(
                Object.entries(filter).filter(([, value]) => value !== ''),
            );
            const visit = ++latestVisit.current;

            router.get(
                pathname,
                {
                    ...pageQuery,
                    ...(search && { search }),
                    ...(isSorted.current && { sort }),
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
        [url, pageQuery],
    );

    return { update, isLoading };
}
