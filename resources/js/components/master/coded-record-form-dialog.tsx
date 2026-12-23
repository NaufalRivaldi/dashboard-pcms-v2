import { useForm } from '@inertiajs/react';
import ActiveField from '@/components/active-field';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { Input } from '@/components/ui/input';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import type { CodedRecord } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

export type SaveRoutes = {
    store: () => RouteDefinition<'post'>;
    update: (id: number) => RouteDefinition<'put'>;
};

type FormProps = {
    record: CodedRecord | null;
    routes: SaveRoutes;
    onSaved: () => void;
};

function CodedRecordForm({ record, routes, onSaved }: FormProps) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        code: record?.code ?? '',
        name: record?.name ?? '',
        is_active: record?.is_active ?? true,
    });

    const handleSubmit = () => {
        submit(record ? routes.update(record.id) : routes.store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm onSubmit={handleSubmit} processing={processing}>
            <FormField id="code" label={t('Code')} error={errors.code}>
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

            <ActiveField
                checked={data.is_active}
                onChange={(checked) => setData('is_active', checked)}
                error={errors.is_active}
            />
        </DialogForm>
    );
}

type Props = DialogState & {
    record: CodedRecord | null;
    title: string;
    description: string;
    routes: SaveRoutes;
};

export default function CodedRecordFormDialog({
    record,
    routes,
    ...dialog
}: Props) {
    return (
        <FormDialog {...dialog}>
            <CodedRecordForm
                record={record}
                routes={routes}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
