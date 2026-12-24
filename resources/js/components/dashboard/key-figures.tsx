import { Card } from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';
import type { MonthlyChange, PeriodFigures } from '@/types';

type KeyFigureProps = {
    label: string;
    value: string;
    change?: string | null;
};

function KeyFigure({ label, value, change }: KeyFigureProps) {
    return (
        <Card className="gap-1 px-6 py-4">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-xl font-semibold break-words">{value}</dd>
            {change && (
                <dd className="text-sm text-muted-foreground">{change}</dd>
            )}
        </Card>
    );
}

type Props = {
    month: PeriodFigures;
    previousPeriod: string;
    change: MonthlyChange | null;
};

export default function KeyFigures({ month, previousPeriod, change }: Props) {
    const { t, locale, formatMoney, formatNumber, formatPeriod } =
        useTranslation();

    const money = (amount: string | null) =>
        amount === null ? '-' : formatMoney(amount);
    const signed = (value: number) =>
        `${value > 0 ? '+' : ''}${formatNumber(value)}`;
    const formatPercentage = (value: number) =>
        new Intl.NumberFormat(locale, {
            style: 'percent',
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
            signDisplay: 'exceptZero',
        }).format(value / 100);
    const revenueChange =
        change?.revenue != null
            ? formatPercentage(Number(change.revenue))
            : null;

    return (
        <section aria-label={t('Key figures')}>
            <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KeyFigure
                    label={t('Revenue')}
                    value={money(month.total)}
                    change={revenueChange}
                />
                <KeyFigure
                    label={t('Royalty')}
                    value={money(month.royalty)}
                    change={revenueChange}
                />
                <KeyFigure
                    label={t('Active students')}
                    value={
                        month.active === null ? '-' : formatNumber(month.active)
                    }
                    change={change && signed(change.active)}
                />
                <KeyFigure
                    label={t('Approved reports')}
                    value={t(':count of :total', {
                        count: formatNumber(month.reports),
                        total: formatNumber(month.expected_reports),
                    })}
                />
            </dl>
            {change && (
                <p className="mt-2 text-sm text-muted-foreground">
                    {t(
                        'Changes since :month compare only branches approved in both months: :count.',
                        {
                            month: formatPeriod(previousPeriod),
                            count: formatNumber(change.branches),
                        },
                    )}
                </p>
            )}
        </section>
    );
}
