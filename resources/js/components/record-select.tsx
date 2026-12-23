import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { RecordOption } from '@/types';

type Props = {
    id: string;
    value: number | null;
    onChange: (value: number) => void;
    options: RecordOption[];
    placeholder: string;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

/** Offers active records. An inactive one is only listed while it is the current value. */
export default function RecordSelect({
    value,
    onChange,
    options,
    placeholder,
    ...control
}: Props) {
    const { t } = useTranslation();
    const choices = options.filter(
        (option) => option.is_active || option.id === value,
    );

    return (
        <Select
            value={value === null ? '' : String(value)}
            onValueChange={(selected) => onChange(Number(selected))}
        >
            <SelectTrigger {...control} className="w-full">
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent avoidCollisions className="max-h-72">
                {choices.map((option) => (
                    <SelectItem key={option.id} value={String(option.id)}>
                        {option.is_active
                            ? option.name
                            : t(':name (inactive)', { name: option.name })}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
