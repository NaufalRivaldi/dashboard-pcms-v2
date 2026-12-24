import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { TableFilter, TableState } from '@/types';

const SEARCH_DELAY_IN_MS = 300;
const ALL = 'all';

type Props = {
    state: TableState;
    filters: TableFilter[];
    searchPlaceholder: string;
    actions?: ReactNode;
    onChange: (changes: Partial<TableState>) => void;
};

export default function DataTableToolbar({
    state,
    filters,
    searchPlaceholder,
    actions,
    onChange,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(state.search);
    const searchTimer = useRef<number>(undefined);
    const latestOnChange = useRef(onChange);

    useEffect(() => {
        latestOnChange.current = onChange;
    }, [onChange]);

    useEffect(() => () => window.clearTimeout(searchTimer.current), []);

    const handleSearch = (value: string) => {
        setSearch(value);
        window.clearTimeout(searchTimer.current);
        searchTimer.current = window.setTimeout(
            () => latestOnChange.current({ search: value.trim() }),
            SEARCH_DELAY_IN_MS,
        );
    };

    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center print:hidden">
            <div className="relative w-full sm:max-w-xs">
                <Search
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    type="search"
                    className="pl-9"
                    value={search}
                    onChange={(event) => handleSearch(event.target.value)}
                    placeholder={t(searchPlaceholder)}
                    aria-label={t(searchPlaceholder)}
                />
            </div>

            {filters.map((filter) => (
                <Select
                    key={filter.key}
                    value={state.filter[filter.key] ?? ALL}
                    onValueChange={(value) =>
                        onChange({
                            filter: {
                                ...state.filter,
                                [filter.key]: value === ALL ? '' : value,
                            },
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full sm:w-auto"
                        aria-label={t(filter.label)}
                    >
                        <span className="flex gap-2">
                            <span className="text-muted-foreground">
                                {t(filter.label)}:
                            </span>
                            <SelectValue />
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>{t('All')}</SelectItem>
                        {filter.options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {t(option.label)}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            ))}

            {actions && <div className="sm:ml-auto">{actions}</div>}
        </div>
    );
}
