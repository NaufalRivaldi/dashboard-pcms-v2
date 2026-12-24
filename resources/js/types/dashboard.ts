import type { MissingReportState } from '@/types/analysis';
import type { ReportBranch, ReportStatus, ReportStep } from '@/types/report';

export type AwaitingApproval = {
    total: number;
    /** Longest waiting first. */
    reports: {
        id: number;
        period: string;
        branch: ReportBranch;
        submitted_at: string;
    }[];
};

export type NotSubmitted = {
    total: number;
    branches: (ReportBranch & {
        id: number;
        state: MissingReportState;
        report_id: number | null;
    })[];
};

/** A report without a status has not been started. */
export type OwnReport = {
    id: number | null;
    period: string;
    status: ReportStatus | null;
    sent_back: { step: ReportStep; note: string | null } | null;
};

/** A list that is not for this user is null. */
export type DashboardToDo = {
    awaiting_approval: AwaitingApproval | null;
    not_submitted: NotSubmitted | null;
    own_reports: OwnReport[] | null;
};

/** Only of the branches approved in both months. */
export type MonthlyChange = {
    branches: number;
    /** In percent. */
    revenue: string | null;
    active: number;
};
