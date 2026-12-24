import FormField from '@/components/form-field';
import { MonthSelect, YearSelect } from '@/components/period-selects';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type {
    AnalysisLimits,
    AnalysisRange,
    FilterErrors,
    PeriodUnit,
} from '@/types';

type UnitFieldProps = {
    value: PeriodUnit;
    onChange: (unit: PeriodUnit) => void;
    error?: string;
};

export function UnitField({ value, onChange, error }: UnitFieldProps) {
    const { t } = useTranslation();

    return (
        <FormField id="unit" label={t('Per')} error={error} className="lg:w-32">
            {(control) => (
                <Select
                    value={value}
                    onValueChange={(unit) => onChange(unit as PeriodUnit)}
                >
                    <SelectTrigger {...control} className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="month">{t('Month')}</SelectItem>
                        <SelectItem value="year">{t('Year')}</SelectItem>
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}

type PeriodFieldProps = {
    id: string;
    label: string;
    value: string;
    onChange: (period: string) => void;
    limits: AnalysisLimits;
    error?: string;
};

/** A year, or a month with its year. */
export function PeriodField({
    id,
    label,
    value,
    onChange,
    limits,
    error,
}: PeriodFieldProps) {
    const { t } = useTranslation();
    const first = Number(limits.first.slice(0, 4));
    const isMonth = value.includes('-');

    return (
        <FormField
            id={id}
            label={label}
            error={error}
            className={isMonth ? 'lg:w-64' : 'lg:w-32'}
        >
            {(control) =>
                isMonth ? (
                    <div className="grid grid-cols-[3fr_2fr] gap-2">
                        <MonthSelect
                            {...control}
                            value={value}
                            onChange={onChange}
                            latest={limits.latest}
                        />
                        <YearSelect
                            aria-label={`${label}: ${t('Year')}`}
                            value={value}
                            onChange={onChange}
                            first={first}
                            latest={limits.latest}
                        />
                    </div>
                ) : (
                    <YearSelect
                        {...control}
                        value={value}
                        onChange={onChange}
                        first={first}
                        latest={limits.latest}
                    />
                )
            }
        </FormField>
    );
}

/** The whole year for a year, and all its months for a month. */
export function convertRange(
    { to }: Pick<AnalysisRange, 'to'>,
    unit: PeriodUnit,
    latest: string,
): AnalysisRange {
    const year = to.slice(0, 4);

    if (unit === 'year') {
        return { unit, from: year, to: year };
    }

    const lastMonth = `${year}-12`;

    return {
        unit,
        from: `${year}-01`,
        to: lastMonth > latest ? latest : lastMonth,
    };
}

type Props = {
    value: AnalysisRange;
    onChange: (range: AnalysisRange) => void;
    limits: AnalysisLimits;
    errors: FilterErrors;
};

export default function RangeFields({
    value,
    onChange,
    limits,
    errors,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <UnitField
                value={value.unit}
                onChange={(unit) =>
                    onChange(convertRange(value, unit, limits.latest))
                }
                error={errors.unit}
            />
            <PeriodField
                id="from"
                label={t('From')}
                value={value.from}
                onChange={(from) => onChange({ ...value, from })}
                limits={limits}
                error={errors.from}
            />
            <PeriodField
                id="to"
                label={t('To')}
                value={value.to}
                onChange={(to) => onChange({ ...value, to })}
                limits={limits}
                error={errors.to}
            />
        </>
    );
}

export function RangeText({ range }: { range: AnalysisRange }) {
    const { t, formatPeriod } = useTranslation();

    return range.from === range.to
        ? formatPeriod(range.from)
        : t(':from to :to', {
              from: formatPeriod(range.from),
              to: formatPeriod(range.to),
          });
}
