import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import DataTable from '@/components/data-table/data-table';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import RowActions from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { paymentTypeLabels, toFilterOptions } from '@/lib/reports';
import PaymentFormDialog from '@/pages/reports/payment-form-dialog';
import { index, show } from '@/routes/reports';
import { destroy } from '@/routes/reports/payments';
import type {
    Column,
    MonthlyReport,
    Paginated,
    ReportPayment,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    report: Pick<MonthlyReport, 'id' | 'period' | 'branch'>;
    payments: Paginated<ReportPayment>;
    table: TableState;
    can: { update: boolean };
};

const filters: TableFilter[] = [
    {
        key: 'type',
        label: translatable('Type'),
        options: toFilterOptions(paymentTypeLabels),
    },
];

function paymentName(payment: ReportPayment): string {
    return [payment.order_code, payment.payer_name].filter(Boolean).join(', ');
}

export default function ReportPayments({
    report,
    payments,
    table,
    can,
}: Props) {
    const { t, formatMonth, formatMoney } = useTranslation();
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<ReportPayment>();

    const columns: Column<ReportPayment>[] = [
        {
            key: 'order_code',
            header: translatable('Order code'),
            sortable: true,
            cell: (payment) => payment.order_code ?? '-',
        },
        {
            key: 'payer_name',
            header: translatable('Payer'),
            sortable: true,
            cell: (payment) => payment.payer_name ?? '-',
        },
        {
            key: 'type',
            header: translatable('Type'),
            sortable: true,
            cell: (payment) => t(paymentTypeLabels[payment.type]),
        },
        {
            key: 'amount',
            header: translatable('Amount'),
            sortable: true,
            className: 'text-right',
            cell: (payment) => formatMoney(payment.amount),
        },
    ];

    if (can.update) {
        columns.push({
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right',
            cell: (payment) => (
                <RowActions
                    name={paymentName(payment)}
                    onEdit={() => openForm(payment)}
                    onDelete={() => openConfirm(payment)}
                />
            ),
        });
    }

    return (
        <>
            <Head title={t('Payments')} />

            <div className="px-4 py-6">
                <Button variant="ghost" size="sm" className="mb-4" asChild>
                    <Link href={show(report.id)}>
                        <ArrowLeft />
                        {t('Back to the report')}
                    </Link>
                </Button>

                <Heading
                    title={t('Payments')}
                    description={`${report.branch.name} (${report.branch.code}), ${formatMonth(report.period)}`}
                />

                <DataTable
                    rows={payments}
                    state={table}
                    columns={columns}
                    filters={filters}
                    searchPlaceholder={translatable(
                        'Search order code or payer...',
                    )}
                    emptyMessage={translatable('No payments found.')}
                />
            </div>

            {selected && (
                <>
                    <PaymentFormDialog
                        {...form}
                        reportId={report.id}
                        payment={selected}
                    />
                    <DeleteRecordDialog
                        {...confirm}
                        title={t('Delete payment')}
                        name={paymentName(selected)}
                        route={destroy({
                            report: report.id,
                            payment: selected.id,
                        })}
                    />
                </>
            )}
        </>
    );
}

ReportPayments.layout = {
    breadcrumbs: [
        {
            title: translatable('Reports'),
            href: index(),
        },
        {
            title: translatable('Payments'),
            href: index(),
        },
    ],
};
