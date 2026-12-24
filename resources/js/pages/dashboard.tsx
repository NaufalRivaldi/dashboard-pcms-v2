import { Head } from '@inertiajs/react';
import { lazy, Suspense, useSyncExternalStore } from 'react';
import type { MapLocation } from '@/components/branch-map';
import Heading from '@/components/heading';
import { Skeleton } from '@/components/ui/skeleton';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { BranchLocation } from '@/types';

const BranchMap = lazy(() => import('@/components/branch-map'));

const noChanges = () => () => {};

function titleOf({ code, name }: BranchLocation): string {
    return `${code} - ${name}`;
}

export default function Dashboard({
    branches,
}: {
    branches: BranchLocation[];
}) {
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
        <>
            <Head title={t('Dashboard')} />

            <div className="flex flex-1 flex-col px-4 py-6">
                <Heading
                    title={t('Dashboard')}
                    description={
                        branches.length > 0
                            ? t('Where the active branches are')
                            : t('There are no active branches to show yet.')
                    }
                />

                <section
                    aria-label={t('Map of the branches')}
                    className="isolate h-[65svh] min-h-80 overflow-hidden rounded-lg border"
                >
                    {isInBrowser ? (
                        <Suspense fallback={loading}>
                            <BranchMap locations={locations} />
                        </Suspense>
                    ) : (
                        loading
                    )}
                </section>

                {unplaced.length > 0 && (
                    <section className="mt-6">
                        <h2 className="mb-2 font-medium">
                            {t('Branches without a position on the map')}
                        </h2>
                        <ul className="grid gap-1 text-sm text-muted-foreground sm:grid-cols-2 lg:grid-cols-3">
                            {unplaced.map((branch) => (
                                <li key={branch.id}>{titleOf(branch)}</li>
                            ))}
                        </ul>
                    </section>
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
