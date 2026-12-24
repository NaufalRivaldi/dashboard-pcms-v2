import { Head } from '@inertiajs/react';
import { lazy, Suspense, useSyncExternalStore } from 'react';
import type { MapLocation } from '@/components/branch-map';
import KeyFigures from '@/components/dashboard/key-figures';
import ToDoLists from '@/components/dashboard/to-do-lists';
import Trends from '@/components/dashboard/trends';
import Heading from '@/components/heading';
import { Skeleton } from '@/components/ui/skeleton';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type {
    BranchLocation,
    DashboardToDo,
    MonthlyChange,
    PeriodFigures,
} from '@/types';

type Props = {
    /** The last finished month. */
    period: string;
    toDo: DashboardToDo;
    /** The twelve months up to the period. */
    trend: PeriodFigures[];
    change: MonthlyChange | null;
    branches: BranchLocation[];
};

const BranchMap = lazy(() => import('@/components/branch-map'));

const noChanges = () => () => {};

function titleOf({ code, name }: BranchLocation): string {
    return `${code} - ${name}`;
}

function BranchPositions({ branches }: Pick<Props, 'branches'>) {
    const { t } = useTranslation();
    const isInBrowser = useSyncExternalStore(
        noChanges,
        () => true,
        () => false,
    );

    const locations = branches.flatMap((branch): MapLocation[] =>
        branch.latitude === null || branch.longitude === null
            ? []
            : [
                  {
                      id: branch.id,
                      title: titleOf(branch),
                      description: branch.region,
                      position: [branch.latitude, branch.longitude],
                  },
              ],
    );
    const unplaced = branches.filter(
        ({ latitude, longitude }) => latitude === null || longitude === null,
    );
    const loading = <Skeleton className="size-full" />;

    return (
        <section>
            <h2 className="mb-3 font-semibold">
                {t('Where the active branches are')}
            </h2>
            <div
                role="region"
                aria-label={t('Map of the branches')}
                className="isolate h-96 overflow-hidden rounded-lg border"
            >
                {isInBrowser ? (
                    <Suspense fallback={loading}>
                        <BranchMap locations={locations} />
                    </Suspense>
                ) : (
                    loading
                )}
            </div>

            {unplaced.length > 0 && (
                <div className="mt-6">
                    <h3 className="mb-2 font-medium">
                        {t('Branches without a position on the map')}
                    </h3>
                    <ul className="grid gap-1 text-sm text-muted-foreground sm:grid-cols-2 lg:grid-cols-3">
                        {unplaced.map((branch) => (
                            <li key={branch.id}>{titleOf(branch)}</li>
                        ))}
                    </ul>
                </div>
            )}
        </section>
    );
}

export default function Dashboard({
    period,
    toDo,
    trend,
    change,
    branches,
}: Props) {
    const { t, formatPeriod } = useTranslation();
    const [previousMonth, month] = trend.slice(-2);

    return (
        <>
            <Head title={t('Dashboard')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Dashboard')}
                    description={
                        branches.length > 0
                            ? t('Approved numbers of :month', {
                                  month: formatPeriod(period),
                              })
                            : t('There are no active branches to show yet.')
                    }
                />

                {branches.length > 0 && (
                    <div className="grid grid-cols-1 gap-6">
                        <ToDoLists toDo={toDo} period={period} />
                        <KeyFigures
                            month={month}
                            previousPeriod={previousMonth.period}
                            change={change}
                        />
                        <Trends trend={trend} />
                        <BranchPositions branches={branches} />
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: translatable('Dashboard'),
            href: dashboard(),
        },
    ],
};
