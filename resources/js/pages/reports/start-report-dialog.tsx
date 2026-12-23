import { useForm, usePage } from '@inertiajs/react';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import RecordSelect from '@/components/record-select';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/reports';
import type { CodedRecord } from '@/types';

export type StartReportOptions = {
    branches: CodedRecord[];
    firstYear: number;
    latestPeriod: string;
};

type StartReportData = {
    period: string;
    branch_id: number | null;
};

const MONTHS = Array.from({ length: 12 }, (_, index) =>
    String(index + 1).padStart(2, '0'),
);

function previousMonth(period: string): string {
    const date = new Date(period);
    date.setUTCMonth(date.getUTCMonth() - 1);

    return date.toISOString().slice(0, 7);
}

function StartReportForm({ options }: { options: StartReportOptions }) {
    const { t, locale } = useTranslation();
    const { auth } = usePage().props;
    const { data, setData, submit, processing, errors } =
        useForm<StartReportData>({
            period: previousMonth(options.latestPeriod),
            branch_id: null,
        });

    const [year, month] = data.period.split('-');
    const latestYear = Number(options.latestPeriod.slice(0, 4));
    const years = Array.from(
        { length: latestYear - options.firstYear + 1 },
        (_, index) => String(latestYear - index),
    );
    const monthName = new Intl.DateTimeFormat(locale, {
        month: 'long',
        timeZone: 'UTC',
    });

    return (
        <DialogForm
            onSubmit={() => submit(store())}
            processing={processing}
            submitLabel={t('Open report')}
        >
            {auth.user.role === 'admin' && (
                <FormField
                    id="branch_id"
                    label={t('Branch')}
                    error={errors.branch_id}
                >
                    {(control) => (
                        <RecordSelect
                            {...control}
                            value={data.branch_id}
                            onChange={(value) => setData('branch_id', value)}
                            options={options.branches.map((branch) => ({
                                ...branch,
                                name: `${branch.code} - ${branch.name}`,
                            }))}
                            placeholder={t('Choose a branch')}
                        />
                    )}
                </FormField>
            )}

            <div className="grid grid-cols-2 gap-4">
                <FormField id="month" label={t('Month')} error={errors.period}>
                    {(control) => (
                        <Select
                            value={month}
                            onValueChange={(value) =>
                                setData('period', `${year}-${value}`)
                            }
                        >
                            <SelectTrigger {...control} className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent avoidCollisions className="max-h-72">
                                {MONTHS.map((value) => (
                                    <SelectItem
                                        key={value}
                                        value={value}
                                        disabled={
                                            `${year}-${value}` >
                                            options.latestPeriod.slice(0, 7)
                                        }
                                    >
                                        {monthName.format(
                                            new Date(`2000-${value}-01`),
                                        )}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                </FormField>

                <FormField id="year" label={t('Year')}>
                    {(control) => (
                        <Select
                            value={year}
                            onValueChange={(value) =>
                                setData('period', `${value}-${month}`)
                            }
                        >
                            <SelectTrigger {...control} className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent avoidCollisions className="max-h-72">
                                {years.map((value) => (
                                    <SelectItem key={value} value={value}>
                                        {value}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                </FormField>
            </div>
        </DialogForm>
    );
}

type Props = DialogState & {
    options: StartReportOptions;
};

export default function StartReportDialog({ options, ...dialog }: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={t('New report')}
            description={t(
                'Choose the month. A report that already exists is opened.',
            )}
        >
            <StartReportForm options={options} />
        </FormDialog>
    );
}
