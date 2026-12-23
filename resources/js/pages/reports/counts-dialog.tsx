import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { DialogState } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { reportPartLabels } from '@/lib/reports';
import type { StudentsCount } from '@/types';

export type CountsPart = 'subjects' | 'education_levels';

type Props = DialogState & {
    part: CountsPart;
    counts: StudentsCount[];
};

export default function CountsDialog({ part, counts, ...dialog }: Props) {
    const { t, formatNumber } = useTranslation();
    const total = counts.reduce((sum, count) => sum + count.students_count, 0);

    return (
        <Dialog {...dialog}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t(reportPartLabels[part])}</DialogTitle>
                    <DialogDescription>
                        {t('Names without students are not listed.')}
                    </DialogDescription>
                </DialogHeader>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('Name')}</TableHead>
                            <TableHead className="text-right">
                                {t('Students')}
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {counts.map((count) => (
                            <TableRow key={count.id}>
                                <TableCell>{count.name}</TableCell>
                                <TableCell className="text-right">
                                    {formatNumber(count.students_count)}
                                </TableCell>
                            </TableRow>
                        ))}
                        <TableRow className="font-medium">
                            <TableCell>{t('Total')}</TableCell>
                            <TableCell className="text-right">
                                {formatNumber(total)}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </DialogContent>
        </Dialog>
    );
}
