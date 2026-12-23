import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { AppLocale, Replacements } from '@/lib/i18n';
import { translate } from '@/lib/i18n';

export type UseTranslationReturn = {
    t: (key: string, replacements?: Replacements) => string;
    locale: AppLocale;
    formatNumber: (value: number) => string;
    formatMoney: (amount: string | number) => string;
    formatMonth: (period: string) => string;
    formatDateTime: (timestamp: string) => string;
};

export function useTranslation(): UseTranslationReturn {
    const { locale } = usePage().props;

    const t = useCallback(
        (key: string, replacements?: Replacements) =>
            translate(locale, key, replacements),
        [locale],
    );

    const formatNumber = useCallback(
        (value: number) => new Intl.NumberFormat(locale).format(value),
        [locale],
    );

    const formatMoney = useCallback(
        (amount: string | number) =>
            new Intl.NumberFormat(locale, {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 2,
            }).format(Number(amount)),
        [locale],
    );

    const formatMonth = useCallback(
        (period: string) =>
            new Intl.DateTimeFormat(locale, {
                month: 'long',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(new Date(period)),
        [locale],
    );

    const formatDateTime = useCallback(
        (timestamp: string) =>
            new Intl.DateTimeFormat(locale, {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(new Date(timestamp)),
        [locale],
    );

    return {
        t,
        locale,
        formatNumber,
        formatMoney,
        formatMonth,
        formatDateTime,
    };
}
