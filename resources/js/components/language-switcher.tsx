import { router } from '@inertiajs/react';
import {
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';
import type { AppLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { update } from '@/routes/locale';

const languages: { value: AppLocale; name: string }[] = [
    { value: 'id', name: 'Bahasa Indonesia' },
    { value: 'en', name: 'English' },
];

function switchLanguage(locale: string) {
    router.put(
        update.url(),
        { locale },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => router.flushAll(),
        },
    );
}

export default function LanguageSwitcher({
    variant,
}: {
    variant: 'menu' | 'inline';
}) {
    const { t, locale } = useTranslation();

    if (variant === 'menu') {
        return (
            <DropdownMenuRadioGroup
                value={locale}
                onValueChange={switchLanguage}
                aria-label={t('Language')}
            >
                {languages.map(({ value, name }) => (
                    <DropdownMenuRadioItem
                        key={value}
                        value={value}
                        lang={value}
                    >
                        {name}
                    </DropdownMenuRadioItem>
                ))}
            </DropdownMenuRadioGroup>
        );
    }

    return (
        <div
            role="group"
            aria-label={t('Language')}
            className="flex justify-center gap-4 text-sm"
        >
            {languages.map(({ value, name }) => (
                <button
                    key={value}
                    type="button"
                    lang={value}
                    aria-pressed={locale === value}
                    onClick={() => switchLanguage(value)}
                    className={cn(
                        'cursor-pointer rounded-sm text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none',
                        locale === value &&
                            'font-medium text-foreground underline underline-offset-4',
                    )}
                >
                    {name}
                </button>
            ))}
        </div>
    );
}
