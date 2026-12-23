import { useForm } from '@inertiajs/react';
import ActiveField from '@/components/active-field';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import RecordSelect from '@/components/record-select';
import { Input } from '@/components/ui/input';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { store, update } from '@/routes/branches';
import type { Branch, BranchOptions } from '@/types';

type FormProps = {
    branch: Branch | null;
    options: BranchOptions;
    onSaved: () => void;
};

function BranchForm({ branch, options, onSaved }: FormProps) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        code: branch?.code ?? '',
        name: branch?.name ?? '',
        region_id: branch?.region_id ?? null,
        sub_region_id: branch?.sub_region_id ?? null,
        owner_id: branch?.owner_id ?? null,
        latitude: branch?.latitude ?? '',
        longitude: branch?.longitude ?? '',
        is_active: branch?.is_active ?? true,
    });

    const handleSubmit = () => {
        submit(branch ? update(branch.id) : store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm
            onSubmit={handleSubmit}
            processing={processing}
            className="sm:grid-cols-2"
        >
            <FormField
                id="code"
                label={t('Code')}
                error={errors.code}
                hint={t('Upload file names start with this code.')}
            >
                {(control) => (
                    <Input
                        {...control}
                        value={data.code}
                        onChange={(event) =>
                            setData('code', event.target.value)
                        }
                        className="uppercase"
                        maxLength={20}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField id="name" label={t('Name')} error={errors.name}>
                {(control) => (
                    <Input
                        {...control}
                        value={data.name}
                        onChange={(event) =>
                            setData('name', event.target.value)
                        }
                        maxLength={255}
                        autoComplete="off"
                        required
                    />
                )}
            </FormField>

            <FormField
                id="region_id"
                label={t('Region')}
                error={errors.region_id}
            >
                {(control) => (
                    <RecordSelect
                        {...control}
                        value={data.region_id}
                        onChange={(value) => setData('region_id', value)}
                        options={options.regions}
                        placeholder={t('Choose a region')}
                    />
                )}
            </FormField>

            <FormField
                id="sub_region_id"
                label={t('Sub-region')}
                error={errors.sub_region_id}
            >
                {(control) => (
                    <RecordSelect
                        {...control}
                        value={data.sub_region_id}
                        onChange={(value) => setData('sub_region_id', value)}
                        options={options.subRegions}
                        placeholder={t('Choose a sub-region')}
                    />
                )}
            </FormField>

            <FormField
                id="owner_id"
                label={t('Owner')}
                error={errors.owner_id}
                className="sm:col-span-2"
            >
                {(control) => (
                    <RecordSelect
                        {...control}
                        value={data.owner_id}
                        onChange={(value) => setData('owner_id', value)}
                        options={options.owners}
                        placeholder={t('Choose an owner')}
                    />
                )}
            </FormField>

            <FormField
                id="latitude"
                label={t('Latitude')}
                error={errors.latitude}
                hint={t('Optional, for the map. Example: :value', {
                    value: '-6.2',
                })}
            >
                {(control) => (
                    <Input
                        {...control}
                        value={data.latitude}
                        onChange={(event) =>
                            setData('latitude', event.target.value)
                        }
                        autoComplete="off"
                    />
                )}
            </FormField>

            <FormField
                id="longitude"
                label={t('Longitude')}
                error={errors.longitude}
                hint={t('Optional, for the map. Example: :value', {
                    value: '106.8',
                })}
            >
                {(control) => (
                    <Input
                        {...control}
                        value={data.longitude}
                        onChange={(event) =>
                            setData('longitude', event.target.value)
                        }
                        autoComplete="off"
                    />
                )}
            </FormField>

            <ActiveField
                checked={data.is_active}
                onChange={(checked) => setData('is_active', checked)}
                error={errors.is_active}
                className="sm:col-span-2"
            />
        </DialogForm>
    );
}

type Props = DialogState & {
    branch: Branch | null;
    options: BranchOptions;
};

export default function BranchFormDialog({
    branch,
    options,
    ...dialog
}: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={branch ? t('Edit branch') : t('New branch')}
            description={t(
                'The owner can view the reports of this branch. Its users are set on the Users page.',
            )}
            className="sm:max-w-2xl"
        >
            <BranchForm
                branch={branch}
                options={options}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
