import type { RecordReference } from '@/types/master';

export type PeriodUnit = 'month' | 'year';

export type BranchGroup = 'branch' | 'region' | 'sub_region';

/** Months are written as 2026-11, years as 2026. */
export type AnalysisRange = {
    unit: PeriodUnit;
    from: string;
    to: string;
};

export type AnalysisLimits = {
    first: string;
    latest: string;
};

/** Everything except the number of branches is null when nothing was reported. */
export type PeriodFigures = {
    period: string;
    branches: number;
    registration: string | null;
    course: string | null;
    total: string | null;
    royalty: string | null;
    active: number | null;
    new: number | null;
    leaving: number | null;
    on_leave: number | null;
};

export type BreakdownRow = RecordReference & {
    counts: Record<string, number | null>;
};

export type AnalysisFigures = {
    branches: number;
    periods: PeriodFigures[];
    totals: Pick<
        PeriodFigures,
        'registration' | 'course' | 'total' | 'royalty' | 'new' | 'leaving'
    >;
    subjects: BreakdownRow[];
    education_levels: BreakdownRow[];
};

export type AnalysisOptions = Record<BranchGroup, RecordReference[]>;

export type AnalysisSelection = RecordReference & {
    group: BranchGroup;
};

export type FilterErrors = Partial<Record<string, string>>;

export type ComparedFigures = RecordReference & {
    figures: AnalysisFigures;
};
