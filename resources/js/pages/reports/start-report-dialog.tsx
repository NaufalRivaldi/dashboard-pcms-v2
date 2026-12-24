import { useForm, usePage } from '@inertiajs/react';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { MonthSelect, YearSelect } from '@/components/period-selects';
import RecordSelect from '@/components/record-select';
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

function previousMonth(period: string): string {
    const date = new Date(period);
    date.setUTCMonth(date.getUTCMonth() - 1);

    return date.toISOString().slice(0, 7);
}

function StartReportForm({ options }: { options: StartReportOptions }) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const { data, setData, submit, processing, errors } =
        useForm<StartReportData>({
            period: previousMonth(options.latestPeriod),
            branch_id: null,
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
                        <MonthSelect
                            {...control}
                            value={data.period}
                            onChange={(value) => setData('period', value)}
                            latest={options.latestPeriod.slice(0, 7)}
                        />
                    )}
                </FormField>

                <FormField id="year" label={t('Year')}>
                    {(control) => (
                        <YearSelect
                            {...control}
                            value={data.period}
                            onChange={(value) => setData('period', value)}
                            first={options.firstYear}
                            latest={options.latestPeriod.slice(0, 7)}
                        />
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
