import { useForm } from '@inertiajs/react';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import ReportWarnings from '@/components/reports/report-warnings';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import {
    missingParts,
    reportPartLabels,
    reportStepLabels,
} from '@/lib/reports';
import { step as takeStep } from '@/routes/reports';
import type { MonthlyReport, ReportPartType, ReportStep } from '@/types';

const descriptions: Record<ReportStep, string> = {
    submit: translatable(
        'The report goes to the approver. You can take it back until it is approved.',
    ),
    take_back: translatable(
        'The report becomes a draft again, so you can change it. Submit it once more when you are done.',
    ),
    return: translatable(
        'The branch gets the report back as a draft, with your note.',
    ),
    approve: translatable('The report is locked after this.'),
    reopen: translatable(
        'The approval is withdrawn. The branch gets the report back as a draft, with your note.',
    ),
};

type FormProps = {
    report: MonthlyReport;
    step: ReportStep;
    onDone: () => void;
};

type StepData = {
    last_event_id: number | null;
    note: string;
    confirmed_zero: ReportPartType[];
};

function StepForm({ report, step, onDone }: FormProps) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm<StepData>({
        last_event_id: report.last_event_id,
        note: '',
        confirmed_zero: [],
    });

    const hasNote = step === 'return' || step === 'reopen';
    const hasWarnings = step === 'submit' || step === 'approve';
    const toConfirm = step === 'submit' ? missingParts(report).confirmable : [];
    const { parts: partsError } = errors as Record<string, string | undefined>;

    const handleSubmit = () => {
        submit(takeStep({ report: report.id, step }), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    const handleConfirm = (type: ReportPartType, isConfirmed: boolean) => {
        const others = data.confirmed_zero.filter((other) => other !== type);

        setData('confirmed_zero', isConfirmed ? [...others, type] : others);
    };

    return (
        <DialogForm
            onSubmit={handleSubmit}
            processing={processing}
            submitLabel={t(reportStepLabels[step])}
        >
            {hasWarnings && <ReportWarnings warnings={report.warnings} />}

            {toConfirm.length > 0 && (
                <fieldset className="grid gap-3">
                    <legend className="mb-3 text-sm">
                        {t(
                            'These parts are missing. Confirm that there were none this month:',
                        )}
                    </legend>
                    {toConfirm.map((type) => (
                        <div key={type} className="flex items-center gap-3">
                            <Checkbox
                                id={`zero-${type}`}
                                checked={data.confirmed_zero.includes(type)}
                                onCheckedChange={(value) =>
                                    handleConfirm(type, value === true)
                                }
                                aria-describedby={
                                    errors.confirmed_zero
                                        ? 'confirmed-zero-error'
                                        : undefined
                                }
                            />
                            <Label htmlFor={`zero-${type}`}>
                                {t(reportPartLabels[type])}: 0
                            </Label>
                        </div>
                    ))}
                    <InputError
                        id="confirmed-zero-error"
                        message={errors.confirmed_zero}
                    />
                </fieldset>
            )}

            {hasNote && (
                <FormField
                    id="note"
                    label={t('Note')}
                    error={errors.note}
                    hint={t('The branch sees this note.')}
                >
                    {(control) => (
                        <Textarea
                            {...control}
                            value={data.note}
                            onChange={(event) =>
                                setData('note', event.target.value)
                            }
                            maxLength={1000}
                            required
                        />
                    )}
                </FormField>
            )}

            <InputError message={partsError} />
        </DialogForm>
    );
}

type Props = DialogState & Omit<FormProps, 'onDone'>;

export default function StepDialog({ report, step, ...dialog }: Props) {
    const { t, formatMonth } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={`${t(reportStepLabels[step])}: ${report.branch.code}, ${formatMonth(report.period)}`}
            description={t(descriptions[step])}
        >
            <StepForm
                key={`${step}-${report.last_event_id}`}
                report={report}
                step={step}
                onDone={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
