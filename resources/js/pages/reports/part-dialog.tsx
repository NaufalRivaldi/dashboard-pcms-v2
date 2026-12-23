import { useState } from 'react';
import { FormDialog, useIsDialogProcessing } from '@/components/form-dialog';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { reportPartLabels } from '@/lib/reports';
import EntryForm from '@/pages/reports/entry-form';
import UploadForm from '@/pages/reports/upload-form';
import type {
    CountOptions,
    MonthlyReport,
    ReportPart,
    ReportPartSource,
} from '@/types';

type ContentProps = {
    report: MonthlyReport;
    part: ReportPart;
    initialSource: ReportPartSource;
    options: CountOptions;
    onSaved: () => void;
};

function PartDialogContent({
    report,
    part,
    initialSource,
    options,
    onSaved,
}: ContentProps) {
    const { t } = useTranslation();
    const [source, setSource] = useState(initialSource);
    const isProcessing = useIsDialogProcessing();

    return (
        <div className="grid gap-6">
            <ToggleGroup
                type="single"
                variant="outline"
                className="w-full"
                aria-label={t('How do you want to fill this part?')}
                value={source}
                disabled={isProcessing}
                onValueChange={(value) => {
                    if (value) {
                        setSource(value as ReportPartSource);
                    }
                }}
            >
                <ToggleGroupItem value="uploaded" className="flex-1">
                    {t('Upload file')}
                </ToggleGroupItem>
                <ToggleGroupItem value="manual" className="flex-1">
                    {t('Enter by hand')}
                </ToggleGroupItem>
            </ToggleGroup>

            {part.source && (
                <Alert role="note">
                    <AlertDescription>
                        {part.edited_by
                            ? t(
                                  'The current data of this part will be replaced, including payments changed by hand.',
                              )
                            : t(
                                  'The current data of this part will be replaced.',
                              )}
                    </AlertDescription>
                </Alert>
            )}

            {source === 'uploaded' ? (
                <UploadForm
                    reportId={report.id}
                    part={part}
                    onSaved={onSaved}
                />
            ) : (
                <EntryForm
                    report={report}
                    part={part.type}
                    options={options}
                    onSaved={onSaved}
                />
            )}
        </div>
    );
}

type Props = DialogState & Omit<ContentProps, 'onSaved'>;

export default function PartDialog({ open, onOpenChange, ...content }: Props) {
    const { t } = useTranslation();

    return (
        <FormDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t(reportPartLabels[content.part.type])}
            description={t('Upload the exported file or type the numbers in.')}
        >
            <PartDialogContent
                {...content}
                onSaved={() => onOpenChange(false)}
            />
        </FormDialog>
    );
}
