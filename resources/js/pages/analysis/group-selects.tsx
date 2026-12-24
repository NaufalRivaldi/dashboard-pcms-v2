import RecordSelect from '@/components/record-select';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import { branchGroupLabels } from '@/lib/analysis';
import type { BranchGroup, RecordReference } from '@/types';

const ALL_BRANCHES = 'all';

type ControlProps = {
    id: string;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

type GroupSelectProps<T> = ControlProps & {
    value: T;
    onChange: (group: T) => void;
};

/** Branches, regions or sub-regions. */
export function GroupSelect(
    props:
        | (GroupSelectProps<BranchGroup | null> & { allowsAll: true })
        | (GroupSelectProps<BranchGroup> & { allowsAll?: false }),
) {
    const { t } = useTranslation();
    const { value, onChange, allowsAll, ...control } = props;

    const change = (selected: string) => {
        if (allowsAll && selected === ALL_BRANCHES) {
            onChange(null);
        } else {
            onChange(selected as BranchGroup);
        }
    };

    return (
        <Select value={value ?? ALL_BRANCHES} onValueChange={change}>
            <SelectTrigger {...control} className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {allowsAll && (
                    <SelectItem value={ALL_BRANCHES}>
                        {t('All branches')}
                    </SelectItem>
                )}
                {Object.entries(branchGroupLabels).map(([group, label]) => (
                    <SelectItem key={group} value={group}>
                        {t(label)}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

type GroupRecordSelectProps = ControlProps & {
    value: number | null;
    onChange: (id: number) => void;
    records: RecordReference[];
};

/** One branch, region or sub-region. */
export function GroupRecordSelect({
    records,
    ...select
}: GroupRecordSelectProps) {
    const { t } = useTranslation();

    return (
        <RecordSelect
            {...select}
            options={records.map((record) => ({ ...record, is_active: true }))}
            placeholder={t('Choose')}
        />
    );
}
