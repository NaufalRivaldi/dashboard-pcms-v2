import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Props = {
    checked: boolean;
    onChange: (checked: boolean) => void;
    error?: string;
    disabled?: boolean;
    className?: string;
};

export default function ActiveField({
    checked,
    onChange,
    error,
    disabled,
    className,
}: Props) {
    const { t } = useTranslation();

    return (
        <div className={cn('grid gap-2', className)}>
            <div className="flex items-center gap-3">
                <Checkbox
                    id="is_active"
                    checked={checked}
                    onCheckedChange={(value) => onChange(value === true)}
                    disabled={disabled}
                />
                <Label htmlFor="is_active">{t('Active')}</Label>
            </div>
            <InputError message={error} />
        </div>
    );
}
