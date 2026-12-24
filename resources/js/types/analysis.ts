import type { RecordReference } from '@/types/master';
import type { ReportPartType } from '@/types/report';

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

/** Everything except the numbers of branches and reports is null when nothing was reported. */
export type PeriodFigures = {
    period: string;
    branches: number;
    reports: number;
    /** One per month and branch, up to the current month. */
    expected_reports: number;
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

export type RankingOrder = 'top' | 'bottom';

type RankedBranch = {
    code: string;
    name: string;
    /** How many months of the period have an approved report. */
    months: number;
};

export type RevenueEntry = RankedBranch & {
    registration: string;
    course: string;
    total: string;
    royalty: string;
};

export type StudentEntry = RankedBranch & {
    active: number;
    new: number;
    leaving: number;
    on_leave: number;
};

/** The counts of the breakdowns are listed by branch code. */
export type Ranking = {
    participants: number;
    revenue: RevenueEntry[];
    students: StudentEntry[];
    subjects: BreakdownRow[];
    education_levels: BreakdownRow[];
};

export type MissingReportState = 'not_started' | 'draft';

export type MissingReport = {
    id: number;
    code: string;
    name: string;
    owner: string | null;
    state: MissingReportState;
    report_id: number | null;
    missing_parts: ReportPartType[];
};
