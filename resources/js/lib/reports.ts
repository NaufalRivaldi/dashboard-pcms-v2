import { translatable } from '@/lib/i18n';
import type {
    MonthlyReport,
    PaymentType,
    ReportPartType,
    ReportStatus,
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

export const paymentTypeLabels: Record<PaymentType, string> = {
    registration: translatable('Registration'),
    course: translatable('Course'),
};

export function toFilterOptions(
    labels: Record<string, string>,
): TableFilter['options'] {
    return Object.entries(labels).map(([value, label]) => ({ value, label }));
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
