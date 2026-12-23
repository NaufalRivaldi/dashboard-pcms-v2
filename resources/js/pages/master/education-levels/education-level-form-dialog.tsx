import { useForm } from '@inertiajs/react';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { store, update } from '@/routes/education-levels';
import type { EducationLevel } from '@/types';

const DEFAULT_COLOR = '#3b82f6';

type FormProps = {
    educationLevel: EducationLevel | null;
    onSaved: () => void;
};

function EducationLevelForm({ educationLevel, onSaved }: FormProps) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        name: educationLevel?.name ?? '',
        color: educationLevel?.color ?? null,
        sort_order: String(educationLevel?.sort_order ?? ''),
    });

    const handleSubmit = () => {
        submit(educationLevel ? update(educationLevel.id) : store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm onSubmit={handleSubmit} processing={processing}>
            <FormField id="name" label={t('Name')} error={errors.name}>
                {(control) => (
                    <Input
                        {...control}
                        value={data.name}
                        onChange={(event) =>
                            setData('name', event.target.value)
                        }
                        className="uppercase"
                        maxLength={100}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField
                id="sort_order"
                label={t('Order')}
                error={errors.sort_order}
                hint={t('Lists and charts follow this order, lowest first.')}
            >
                {(control) => (
                    <Input
                        {...control}
                        type="number"
                        min={0}
                        max={999}
                        value={data.sort_order}
                        onChange={(event) =>
                            setData('sort_order', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>

            <FormField id="color" label={t('Color')} error={errors.color}>
                {(control) => (
                    <div className="flex items-center gap-4">
                        <Input
                            {...control}
                            type="color"
                            value={data.color ?? DEFAULT_COLOR}
                            onChange={(event) =>
                                setData('color', event.target.value)
                            }
                            disabled={data.color === null}
                            className="w-16 p-1"
                        />
                        <div className="flex items-center gap-3">
                            <Checkbox
                                id="no_color"
                                checked={data.color === null}
                                onCheckedChange={(checked) =>
                                    setData(
                                        'color',
                                        checked === true ? null : DEFAULT_COLOR,
                                    )
                                }
                            />
                            <Label htmlFor="no_color">{t('No color')}</Label>
                        </div>
                    </div>
                )}
            </FormField>
        </DialogForm>
    );
}

type Props = DialogState & {
    educationLevel: EducationLevel | null;
};

export default function EducationLevelFormDialog({
    educationLevel,
    ...dialog
}: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={
                educationLevel
                    ? t('Edit education level')
                    : t('New education level')
            }
            description={t('The name must match the name in the LA07 files.')}
        >
            <EducationLevelForm
                educationLevel={educationLevel}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
