import { useForm } from '@inertiajs/react';
import { DialogForm } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import { studentsIn } from '@/lib/reports';
import type { CountsPart } from '@/pages/reports/counts-dialog';
import { enter } from '@/routes/reports/parts';
import type { CountOptions, MonthlyReport, ReportPartType } from '@/types';

const MAXIMUM_STUDENTS = 999999;

type FormProps<TPart extends ReportPartType> = {
    report: MonthlyReport;
    part: TPart;
    onSaved: () => void;
};

type Props = FormProps<ReportPartType> & {
    options: CountOptions;
};

/** Every part has its own kind of numbers: two amounts, students per name, or one number. */
export default function EntryForm({ report, part, options, onSaved }: Props) {
    if (part === 'payments') {
        return <RevenueForm report={report} part={part} onSaved={onSaved} />;
    }

    if (part === 'subjects' || part === 'education_levels') {
        return (
            <CountsForm
                report={report}
                part={part}
                options={options}
                onSaved={onSaved}
            />
        );
    }

    return <StudentsForm report={report} part={part} onSaved={onSaved} />;
}

function RevenueForm({ report, part, onSaved }: FormProps<'payments'>) {
    const { t, formatMoney } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        registration_revenue: report.registration_revenue ?? '',
        course_revenue: report.course_revenue ?? '',
    });

    const fields = [
        { name: 'registration_revenue', label: t('Registration') },
        { name: 'course_revenue', label: t('Course') },
    ] as const;

    return (
        <DialogForm
            onSubmit={() =>
                submit(enter({ report: report.id, part }), {
                    preserveScroll: true,
                    onSuccess: onSaved,
                })
            }
            processing={processing}
        >
            {fields.map(({ name, label }) => (
                <FormField
                    key={name}
                    id={name}
                    label={label}
                    error={errors[name]}
                    hint={
                        data[name] === ''
                            ? t('Total amount, without thousands separators.')
                            : formatMoney(data[name])
                    }
                >
                    {(control) => (
                        <Input
                            {...control}
                            type="number"
                            min={0}
                            step="0.01"
                            value={data[name]}
                            onChange={(event) =>
                                setData(name, event.target.value)
                            }
                            required
                        />
                    )}
                </FormField>
            ))}
        </DialogForm>
    );
}

function CountsForm({
    report,
    part,
    options,
    onSaved,
}: FormProps<CountsPart> & { options: CountOptions }) {
    const { t, formatNumber } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        counts: options[part].map(({ id }) => ({
            id,
            students_count: String(
                report[part].find((count) => count.id === id)?.students_count ??
                    '',
            ),
        })),
    });
    const messages: Partial<Record<string, string>> = errors;
    const total = data.counts.reduce(
        (sum, count) => sum + Number(count.students_count),
        0,
    );

    return (
        <DialogForm
            onSubmit={() =>
                submit(enter({ report: report.id, part }), {
                    preserveScroll: true,
                    onSuccess: onSaved,
                })
            }
            processing={processing}
            className="gap-3"
        >
            <p className="text-sm text-muted-foreground">
                {t('An empty field counts as 0.')}
            </p>

            {options[part].map((option, index) => {
                const id = `count-${option.id}`;
                const error =
                    messages[`counts.${index}.students_count`] ??
                    messages[`counts.${index}.id`];

                return (
                    <div
                        key={option.id}
                        className="grid grid-cols-[1fr_7rem] items-center gap-x-4 gap-y-1"
                    >
                        <Label htmlFor={id}>{option.name}</Label>
                        <Input
                            id={id}
                            type="number"
                            min={0}
                            max={MAXIMUM_STUDENTS}
                            value={data.counts[index]?.students_count ?? ''}
                            onChange={(event) =>
                                setData(
                                    'counts',
                                    data.counts.with(index, {
                                        id: option.id,
                                        students_count: event.target.value,
                                    }),
                                )
                            }
                            aria-invalid={Boolean(error)}
                            aria-describedby={error ? `${id}-error` : undefined}
                        />
                        <InputError
                            id={`${id}-error`}
                            message={error}
                            className="col-span-2"
                        />
                    </div>
                );
            })}

            <InputError message={errors.counts} />

            <p className="flex justify-between border-t pt-3 font-medium">
                <span>{t('Total')}</span>
                <output>{formatNumber(total)}</output>
            </p>
        </DialogForm>
    );
}

function StudentsForm({
    report,
    part,
    onSaved,
}: FormProps<Exclude<ReportPartType, 'payments' | CountsPart>>) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        students_count: String(studentsIn(report, part) ?? ''),
    });

    return (
        <DialogForm
            onSubmit={() =>
                submit(enter({ report: report.id, part }), {
                    preserveScroll: true,
                    onSuccess: onSaved,
                })
            }
            processing={processing}
        >
            <FormField
                id="students_count"
                label={t('Students')}
                error={errors.students_count}
            >
                {(control) => (
                    <Input
                        {...control}
                        type="number"
                        min={0}
                        max={MAXIMUM_STUDENTS}
                        value={data.students_count}
                        onChange={(event) =>
                            setData('students_count', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
        </DialogForm>
    );
}
