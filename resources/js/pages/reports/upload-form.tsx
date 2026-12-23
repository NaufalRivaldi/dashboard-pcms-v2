import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { DialogForm } from '@/components/form-dialog';
import FormField from '@/components/form-field';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { upload } from '@/routes/reports/parts';
import type { FileErrors, ReportPart } from '@/types';

type Props = {
    reportId: number;
    part: ReportPart;
    onSaved: () => void;
};

export default function UploadForm({ reportId, part, onSaved }: Props) {
    const { t } = useTranslation();
    const [refused, setRefused] = useState<FileErrors | null>(null);
    const [attempt, setAttempt] = useState(0);
    const { setData, submit, processing, progress, errors, reset } = useForm<{
        file: File | null;
    }>({ file: null });

    const handleSubmit = () => {
        setRefused(null);

        submit(upload({ report: reportId, part: part.type }), {
            preserveScroll: true,
            onSuccess: ({ flash }) => {
                const fileErrors = flash.fileErrors as FileErrors | undefined;

                if (!fileErrors) {
                    onSaved();

                    return;
                }

                // Browsers cannot send a chosen file that was corrected on disk, so it has to be chosen again.
                setRefused(fileErrors);
                setAttempt((current) => current + 1);
                reset();
            },
        });
    };

    return (
        <DialogForm
            onSubmit={handleSubmit}
            processing={processing}
            submitLabel={t('Upload')}
            className="min-w-0"
        >
            <FormField
                id="file"
                label={t('File')}
                error={errors.file}
                hint={t('Expected file name: :name', {
                    name: part.expected_filename,
                })}
            >
                {(control) => (
                    <Input
                        {...control}
                        key={attempt}
                        type="file"
                        accept=".csv"
                        onChange={(event) =>
                            setData('file', event.target.files?.[0] ?? null)
                        }
                        required
                    />
                )}
            </FormField>

            {progress && (
                <progress
                    className="w-full"
                    value={progress.percentage}
                    max={100}
                    aria-label={t('Upload')}
                />
            )}

            {refused && <RefusedFile refused={refused} />}
        </DialogForm>
    );
}

function RefusedFile({ refused }: { refused: FileErrors }) {
    const { t, formatNumber } = useTranslation();
    const hidden = refused.total - refused.errors.length;

    return (
        <Alert className="border-destructive/50">
            <AlertTitle className="line-clamp-none text-destructive">
                {t('The file was refused. Nothing was changed.')}
            </AlertTitle>
            <AlertDescription className="min-w-0">
                <p className="break-all">{refused.filename}</p>
                <ul
                    className="max-h-48 w-full list-disc space-y-1 overflow-y-auto pl-4 break-words"
                    tabIndex={0}
                    aria-label={t('Errors in the file')}
                >
                    {refused.errors.map((error, index) => (
                        <li key={index}>{error}</li>
                    ))}
                </ul>
                {hidden > 0 && (
                    <p>
                        {t('And :count more errors.', {
                            count: formatNumber(hidden),
                        })}
                    </p>
                )}
            </AlertDescription>
        </Alert>
    );
}
