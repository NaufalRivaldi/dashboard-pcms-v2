import indonesian from '../../../lang/id.json';

export type AppLocale = 'id' | 'en';

export type Replacements = Record<string, string | number>;

const indonesianTexts: Record<string, string> = indonesian;

/** English texts are their own key, so a missing translation falls back to English. */
export function translate(
    locale: AppLocale,
    key: string,
    replacements: Replacements = {},
): string {
    const text = locale === 'id' ? (indonesianTexts[key] ?? key) : key;

    return text.replace(/:([a-z_]+)/gi, (placeholder, name: string) =>
        name in replacements ? String(replacements[name]) : placeholder,
    );
}

/** Marks a text defined outside a component, so the coverage test finds it. */
export function translatable(key: string): string {
    return key;
}
