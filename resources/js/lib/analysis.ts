import { translatable } from '@/lib/i18n';
import type { AnalysisFigures, BranchGroup } from '@/types';

export const branchGroupLabels: Record<BranchGroup, string> = {
    branch: translatable('Branch'),
    region: translatable('Region'),
    sub_region: translatable('Sub-region'),
};

/** The newest period in which any of these figures has a report. */
export function lastReportedPeriod(figures: AnalysisFigures[]): string | null {
    const reported = figures.flatMap(({ periods }) =>
        periods
            .filter(({ branches }) => branches > 0)
            .map(({ period }) => period),
    );

    return reported.sort().at(-1) ?? null;
}

export function toNumber(amount: string | number | null): number | null {
    return amount === null ? null : Number(amount);
}
