import { ChevronLeft, ChevronRight } from 'lucide-react';
import { DEFAULT_PAGE_SIZE } from '@/components/data-table/use-table-query';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { Paginated } from '@/types';

const PAGE_SIZES = [DEFAULT_PAGE_SIZE, 25, 50, 100];

/** First page, last page and the pages around the current one; null marks a gap. */
function visiblePages(current: number, last: number): (number | null)[] {
    const pages = Array.from({ length: last }, (_, index) => index + 1).filter(
        (page) => page === 1 || page === last || Math.abs(page - current) <= 1,
    );

    return pages.flatMap((page, index) =>
        index > 0 && page - pages[index - 1] > 1 ? [null, page] : [page],
    );
}

type Props = {
    rows: Omit<Paginated<unknown>, 'data'>;
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
};

export default function DataTablePagination({
    rows,
    onPageChange,
    onPageSizeChange,
}: Props) {
    const { t, formatNumber } = useTranslation();
    const { current_page, last_page, per_page, from, to, total } = rows;

    if (total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
            <p className="text-sm text-muted-foreground" aria-live="polite">
                {t('Showing :from to :to of :total', {
                    from: formatNumber(from ?? 0),
                    to: formatNumber(to ?? 0),
                    total: formatNumber(total),
                })}
            </p>

            <div className="flex flex-wrap items-center justify-center gap-3 print:hidden">
                <Select
                    value={String(per_page)}
                    onValueChange={(value) => onPageSizeChange(Number(value))}
                >
                    <SelectTrigger size="sm" aria-label={t('Rows per page')}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {PAGE_SIZES.map((pageSize) => (
                            <SelectItem key={pageSize} value={String(pageSize)}>
                                {pageSize}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {last_page > 1 && (
                    <nav
                        className="flex items-center gap-1"
                        aria-label={t('Pages')}
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            aria-label={t('Previous page')}
                            disabled={current_page === 1}
                            onClick={() => onPageChange(current_page - 1)}
                        >
                            <ChevronLeft />
                        </Button>

                        {visiblePages(current_page, last_page).map(
                            (page, index) =>
                                page === null ? (
                                    <span
                                        key={`gap-${index}`}
                                        className="px-1 text-muted-foreground"
                                        aria-hidden="true"
                                    >
                                        …
                                    </span>
                                ) : (
                                    <Button
                                        key={page}
                                        variant={
                                            page === current_page
                                                ? 'outline'
                                                : 'ghost'
                                        }
                                        size="sm"
                                        className="min-w-8 px-2"
                                        aria-label={t('Page :page', { page })}
                                        aria-current={
                                            page === current_page
                                                ? 'page'
                                                : undefined
                                        }
                                        onClick={() => onPageChange(page)}
                                    >
                                        {formatNumber(page)}
                                    </Button>
                                ),
                        )}

                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            aria-label={t('Next page')}
                            disabled={current_page === last_page}
                            onClick={() => onPageChange(current_page + 1)}
                        >
                            <ChevronRight />
                        </Button>
                    </nav>
                )}
            </div>
        </div>
    );
}
