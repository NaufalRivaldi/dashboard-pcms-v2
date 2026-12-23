import { useForm } from '@inertiajs/react';
import ActiveField from '@/components/active-field';
import { DialogForm, FormDialog } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { store, update } from '@/routes/subjects';
import type { Subject } from '@/types';

type FormProps = {
    subject: Subject | null;
    onSaved: () => void;
};

function SubjectForm({ subject, onSaved }: FormProps) {
    const { t } = useTranslation();
    const { data, setData, transform, submit, processing, errors } = useForm({
        name: subject?.name ?? '',
        aliases: subject?.aliases.join('\n') ?? '',
        is_active: subject?.is_active ?? true,
    });
    const aliasesError = Object.entries(errors).find(
        ([field]) => field === 'aliases' || field.startsWith('aliases.'),
    )?.[1];

    transform((form) => ({ ...form, aliases: form.aliases.split('\n') }));

    const handleSubmit = () => {
        submit(subject ? update(subject.id) : store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <DialogForm onSubmit={handleSubmit} processing={processing}>
            <FormField
                id="name"
                label={t('Name')}
                error={errors.name}
                hint={
                    subject
                        ? t(
                              'After a rename, the old name is kept as another spelling.',
                          )
                        : undefined
                }
            >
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
                id="aliases"
                label={t('Other spellings')}
                error={aliasesError}
                hint={t(
                    'Names as they appear in the LA06 files, one per line.',
                )}
            >
                {(control) => (
                    <Textarea
                        {...control}
                        value={data.aliases}
                        onChange={(event) =>
                            setData('aliases', event.target.value)
                        }
                        className="max-h-60 uppercase"
                        rows={4}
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
    subject: Subject | null;
};

export default function SubjectFormDialog({ subject, ...dialog }: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            {...dialog}
            title={subject ? t('Edit subject') : t('New subject')}
            description={t(
                'Upload files are matched by the name and the other spellings.',
            )}
        >
            <SubjectForm
                subject={subject}
                onSaved={() => dialog.onOpenChange(false)}
            />
        </FormDialog>
    );
}
