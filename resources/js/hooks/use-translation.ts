import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { AppLocale, Replacements } from '@/lib/i18n';
import { translate } from '@/lib/i18n';

export type UseTranslationReturn = {
    t: (key: string, replacements?: Replacements) => string;
    locale: AppLocale;
    formatNumber: (value: number) => string;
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

    return { t, locale, formatNumber };
}
