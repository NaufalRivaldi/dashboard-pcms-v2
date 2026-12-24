import { translatable } from '@/lib/i18n';
import type {
    MonthlyReport,
    PaymentType,
    ReportPartType,
    ReportStatus,
    ReportStep,
    TableFilter,
} from '@/types';

export const REPORT_PARTS = 6;

export const reportStatusLabels: Record<ReportStatus, string> = {
    draft: translatable('Draft'),
    submitted: translatable('Submitted'),
    approved: translatable('Approved'),
};

export const reportPartLabels: Record<ReportPartType, string> = {
    payments: translatable('Payments'),
    subjects: translatable('Subjects'),
    education_levels: translatable('Education levels'),
    new_students: translatable('New students'),
    leaving_students: translatable('Leaving students'),
    on_leave_students: translatable('Students on leave'),
};

export const reportStepLabels: Record<ReportStep, string> = {
    submit: translatable('Submit'),
    take_back: translatable('Take back'),
    return: translatable('Return'),
    approve: translatable('Approve'),
    reopen: translatable('Reopen'),
};

export const reportEventLabels: Record<ReportStep, string> = {
    submit: translatable('Submitted'),
    take_back: translatable('Taken back'),
    return: translatable('Returned'),
    approve: translatable('Approved'),
    reopen: translatable('Reopened'),
};

/** A branch may confirm that there were none of these, instead of filling the part. */
const PARTS_CONFIRMABLE_AS_ZERO: ReportPartType[] = [
    'new_students',
    'leaving_students',
    'on_leave_students',
];

export const paymentTypeLabels: Record<PaymentType, string> = {
    registration: translatable('Registration'),
    course: translatable('Course'),
};

export function toFilterOptions(
    labels: Record<string, string>,
): TableFilter['options'] {
    return Object.entries(labels).map(([value, label]) => ({ value, label }));
}

export function missingParts({ parts }: MonthlyReport): {
    required: ReportPartType[];
    confirmable: ReportPartType[];
} {
    const missing = parts
        .filter((part) => part.source === null)
        .map((part) => part.type);

    return {
        required: missing.filter(
            (type) => !PARTS_CONFIRMABLE_AS_ZERO.includes(type),
        ),
        confirmable: missing.filter((type) =>
            PARTS_CONFIRMABLE_AS_ZERO.includes(type),
        ),
    };
}

export function studentsIn(
    report: MonthlyReport,
    part: Exclude<ReportPartType, 'payments'>,
): number | null {
    return {
        subjects: report.active_students_count,
        education_levels: report.education_students_count,
        new_students: report.new_students_count,
        leaving_students: report.leaving_students_count,
        on_leave_students: report.on_leave_students_count,
    }[part];
}
