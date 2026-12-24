import { translatable } from '@/lib/i18n';
import type { AnalysisFigures, BranchGroup, RecordReference } from '@/types';

export const branchGroupLabels: Record<BranchGroup, string> = {
    branch: translatable('Branch'),
    region: translatable('Region'),
    sub_region: translatable('Sub-region'),
};

/** The newest period that all of these figures have reports for, or else any of them. */
export function lastReportedPeriod(figures: AnalysisFigures[]): string | null {
    const reported = figures.map(({ periods }) =>
        periods
            .filter(({ branches }) => branches > 0)
            .map(({ period }) => period),
    );
    const shared = (reported[0] ?? []).filter((period) =>
        reported.every((periods) => periods.includes(period)),
    );

    return shared.at(-1) ?? reported.flat().sort().at(-1) ?? null;
}

export function toNumber(amount: string | number | null): number | null {
    return amount === null ? null : Number(amount);
}

/** All records of several lists. Every list keeps its own order. */
export function mergeRecords(lists: RecordReference[][]): RecordReference[] {
    const merged: RecordReference[] = [];

    for (const list of lists) {
        let position = 0;

        for (const { id, name } of list) {
            const existing = merged.findIndex((record) => record.id === id);

            if (existing === -1) {
                merged.splice(position, 0, { id, name });
                position++;
            } else {
                position = existing + 1;
            }
        }
    }

    return merged;
}
