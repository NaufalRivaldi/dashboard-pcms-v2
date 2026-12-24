import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { AppLocale, Replacements } from '@/lib/i18n';
import { translate } from '@/lib/i18n';

export type UseTranslationReturn = {
    t: (key: string, replacements?: Replacements) => string;
    locale: AppLocale;
    formatNumber: (value: number) => string;
    formatMoney: (amount: string | number) => string;
    formatMoneyShort: (amount: number) => string;
    formatMonth: (period: string) => string;
    formatPeriod: (period: string) => string;
    formatPeriodShort: (period: string) => string;
    formatDateTime: (timestamp: string) => string;
};

function isYear(period: string): boolean {
    return period.length === 4;
}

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
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
                trailingZeroDisplay: 'stripIfInteger',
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

    const formatMoneyShort = useCallback(
        (amount: number) =>
            new Intl.NumberFormat(locale, {
                style: 'currency',
                currency: 'IDR',
                notation: 'compact',
                minimumFractionDigits: 0,
                maximumFractionDigits: 1,
            }).format(amount),
        [locale],
    );

    /** A month such as 2026-11, or a year. */
    const formatPeriod = useCallback(
        (period: string) =>
            isYear(period) ? period : formatMonth(`${period}-01`),
        [formatMonth],
    );

    const formatPeriodShort = useCallback(
        (period: string) =>
            isYear(period)
                ? period
                : new Intl.DateTimeFormat(locale, {
                      month: 'short',
                      year: '2-digit',
                      timeZone: 'UTC',
                  }).format(new Date(`${period}-01`)),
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
        formatMoneyShort,
        formatMonth,
        formatPeriod,
        formatPeriodShort,
        formatDateTime,
    };
}
