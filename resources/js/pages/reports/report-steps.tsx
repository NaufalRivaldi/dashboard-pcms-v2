import { FileDown } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import {
    missingParts,
    reportPartLabels,
    reportStepLabels,
} from '@/lib/reports';
import StepDialog from '@/pages/reports/step-dialog';
import { pdf } from '@/routes/reports';
import type { MonthlyReport, ReportStep } from '@/types';

type Props = {
    report: MonthlyReport;
    steps: ReportStep[];
    canExport: boolean;
};

/** What the user can do with the whole report now. */
export default function ReportSteps({ report, steps, canExport }: Props) {
    const { t } = useTranslation();
    const [selected, setSelected] = useState<ReportStep | null>(null);
    const [isOpen, setIsOpen] = useState(false);

    const missing = steps.includes('submit')
        ? missingParts(report).required
        : [];

    return (
        <>
            {missing.length > 0 && (
                <p id="missing-parts" className="text-sm text-muted-foreground">
                    {t('Still needed before you can submit: :parts.', {
                        parts: missing
                            .map((type) => t(reportPartLabels[type]))
                            .join(', '),
                    })}
                </p>
            )}
            {canExport && (
                <Button variant="outline" size="sm" asChild>
                    <a href={pdf.url(report.id)}>
                        <FileDown />
                        PDF
                    </a>
                </Button>
            )}
            {steps.map((step) => {
                const isBlocked = step === 'submit' && missing.length > 0;

                return (
                    <Button
                        key={step}
                        size="sm"
                        variant={
                            step === 'submit' || step === 'approve'
                                ? 'default'
                                : 'outline'
                        }
                        disabled={isBlocked}
                        aria-describedby={
                            isBlocked ? 'missing-parts' : undefined
                        }
                        onClick={() => {
                            setSelected(step);
                            setIsOpen(true);
                        }}
                    >
                        {t(reportStepLabels[step])}
                    </Button>
                );
            })}

            {selected && (
                <StepDialog
                    open={isOpen}
                    onOpenChange={setIsOpen}
                    report={report}
                    step={selected}
                />
            )}
        </>
    );
}
