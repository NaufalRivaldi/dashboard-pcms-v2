import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';

type ControlProps = {
    id?: string;
    'aria-label'?: string;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

type MonthSelectProps = ControlProps & {
    /** A month such as 2026-11. */
    value: string;
    onChange: (value: string) => void;
    latest: string;
};

type YearSelectProps = ControlProps & {
    /** A year, or a month whose year is changed. */
    value: string;
    onChange: (value: string) => void;
    first: number;
    latest: string;
};

const MONTHS = Array.from({ length: 12 }, (_, index) =>
    String(index + 1).padStart(2, '0'),
);

export function MonthSelect({
    value,
    onChange,
    latest,
    ...control
}: MonthSelectProps) {
    const { locale } = useTranslation();
    const [year, month] = value.split('-');
    const monthName = new Intl.DateTimeFormat(locale, {
        month: 'long',
        timeZone: 'UTC',
    });

    return (
        <Select
            value={month}
            onValueChange={(selected) => onChange(`${year}-${selected}`)}
        >
            <SelectTrigger {...control} className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent avoidCollisions className="max-h-72">
                {MONTHS.map((option) => (
                    <SelectItem
                        key={option}
                        value={option}
                        disabled={`${year}-${option}` > latest}
                    >
                        {monthName.format(new Date(`2000-${option}-01`))}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

export function YearSelect({
    value,
    onChange,
    first,
    latest,
    ...control
}: YearSelectProps) {
    const [year, month] = value.split('-');
    const latestYear = Number(latest.slice(0, 4));
    const years = Array.from({ length: latestYear - first + 1 }, (_, index) =>
        String(latestYear - index),
    );

    const changeYear = (selected: string) => {
        if (month === undefined) {
            onChange(selected);

            return;
        }

        const period = `${selected}-${month}`;
        onChange(period > latest ? latest : period);
    };

    return (
        <Select value={year} onValueChange={changeYear}>
            <SelectTrigger {...control} className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent avoidCollisions className="max-h-72">
                {years.map((option) => (
                    <SelectItem key={option} value={option}>
                        {option}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
