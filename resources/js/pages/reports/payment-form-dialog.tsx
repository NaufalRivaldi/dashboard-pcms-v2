import { useForm } from '@inertiajs/react';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { paymentTypeLabels, toFilterOptions } from '@/lib/reports';
import { update } from '@/routes/reports/payments';
import type { PaymentType, ReportPayment } from '@/types';

type FormProps = {
    reportId: number;
    payment: ReportPayment;
    onSaved: () => void;
};

function PaymentForm({ reportId, payment, onSaved }: FormProps) {
    const { t, formatMoney } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        type: payment.type,
        payer_name: payment.payer_name ?? '',
        amount: payment.amount,
    });

    const handleSubmit = () => {
        submit(update({ report: reportId, payment: payment.id }), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm onSubmit={handleSubmit} processing={processing}>
            <FormField
                id="payer_name"
                label={t('Payer')}
                error={errors.payer_name}
            >
                {(control) => (
                    <Input
                        {...control}
                        value={data.payer_name}
                        onChange={(event) =>
                            setData('payer_name', event.target.value)
                        }
                        maxLength={255}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField id="type" label={t('Type')} error={errors.type}>
                {(control) => (
                    <Select
                        value={data.type}
                        onValueChange={(type) =>
                            setData('type', type as PaymentType)
                        }
                    >
                        <SelectTrigger {...control} className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent avoidCollisions>
                            {toFilterOptions(paymentTypeLabels).map(
                                ({ value, label }) => (
                                    <SelectItem key={value} value={value}>
                                        {t(label)}
                                    </SelectItem>
                                ),
                            )}
                        </SelectContent>
                    </Select>
                )}
            </FormField>

            <FormField
                id="amount"
                label={t('Amount')}
                error={errors.amount}
                hint={formatMoney(data.amount)}
            >
                {(control) => (
                    <Input
                        {...control}
                        type="number"
                        min={0}
                        step="0.01"
                        value={data.amount}
                        onChange={(event) =>
                            setData('amount', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
        </DialogForm>
    );
}

type Props = DialogState & Omit<FormProps, 'onSaved'>;

export default function PaymentFormDialog({
    reportId,
    payment,
    ...dialog
}: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={t('Edit payment :code', { code: payment.order_code ?? '' })}
            description={t(
                'The report will show that payments were edited by hand.',
            )}
        >
            <PaymentForm
                reportId={reportId}
                payment={payment}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
