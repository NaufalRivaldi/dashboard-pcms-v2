import { useTranslation } from '@/hooks/use-translation';
import { reportEventLabels } from '@/lib/reports';
import type { ReportEvent } from '@/types';

export default function ReportHistory({ events }: { events: ReportEvent[] }) {
    const { t, formatDateTime } = useTranslation();

    if (events.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="report-history" className="mt-8">
            <h2 id="report-history" className="mb-3 font-medium">
                {t('History')}
            </h2>
            <ol className="divide-y rounded-lg border">
                {events.map((event) => (
                    <li key={event.id} className="space-y-1 p-4 text-sm">
                        <div className="flex flex-wrap gap-x-3">
                            <span className="font-medium">
                                {t(reportEventLabels[event.step])}
                            </span>
                            <span className="text-muted-foreground">
                                {t('by :name on :time', {
                                    name: event.user,
                                    time: formatDateTime(event.created_at),
                                })}
                            </span>
                        </div>
                        {event.note && (
                            <p className="break-words whitespace-pre-line">
                                {event.note}
                            </p>
                        )}
                    </li>
                ))}
            </ol>
        </section>
    );
}
