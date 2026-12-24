import type { RecordReference } from '@/types/master';

export type ReportStatus = 'draft' | 'submitted' | 'approved';

export type ReportPartType =
    | 'payments'
    | 'subjects'
    | 'education_levels'
    | 'new_students'
    | 'leaving_students'
    | 'on_leave_students';

export type ReportPartSource =
    | 'uploaded'
    | 'manual'
    | 'confirmed_zero'
    | 'migrated';

/** The ways to fill a part from its dialog. */
export type ReportFillSource = Extract<ReportPartSource, 'uploaded' | 'manual'>;

export type ReportStep =
    | 'submit'
    | 'take_back'
    | 'return'
    | 'approve'
    | 'reopen';

export type PaymentType = 'registration' | 'course';

export type ReportBranch = {
    code: string;
    name: string;
};

export type ReportListItem = {
    id: number;
    period: string;
    branch: ReportBranch;
    status: ReportStatus;
    parts_count: number;
    revenue: string | null;
    active_students_count: number | null;
};

/** A part without a source is still missing. */
export type ReportPart = {
    type: ReportPartType;
    expected_filename: string;
    source: ReportPartSource | null;
    original_filename: string | null;
    provided_by: string | null;
    provided_at: string | null;
    edited_by: string | null;
    edited_at: string | null;
};

export type StudentsCount = RecordReference & {
    students_count: number;
};

export type ReportEvent = {
    id: number;
    step: ReportStep;
    note: string | null;
    created_at: string;
    user: string;
};

export type MonthlyReport = {
    id: number;
    period: string;
    branch: ReportBranch;
    status: ReportStatus;
    registration_revenue: string | null;
    course_revenue: string | null;
    active_students_count: number | null;
    education_students_count: number | null;
    new_students_count: number | null;
    leaving_students_count: number | null;
    on_leave_students_count: number | null;
    has_payments: boolean;
    parts: ReportPart[];
    subjects: StudentsCount[];
    education_levels: StudentsCount[];
    warnings: string[];
    last_event_id: number | null;
    /** Newest first. */
    events: ReportEvent[];
};

export type CountOptions = {
    subjects: RecordReference[];
    education_levels: RecordReference[];
};

export type ReportPayment = {
    id: number;
    type: PaymentType;
    order_code: string | null;
    payer_name: string | null;
    amount: string;
};

export type FileErrors = {
    part: ReportPartType;
    filename: string;
    errors: string[];
    total: number;
};
