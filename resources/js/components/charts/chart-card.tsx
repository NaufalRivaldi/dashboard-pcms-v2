import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type Props = {
    title: string;
    description?: string;
    chart?: ReactNode;
    /** The same numbers in full, for reading and for screen readers. */
    table: ReactNode;
};

export default function ChartCard({ title, description, chart, table }: Props) {
    return (
        <Card className="print:mb-6 print:block print:border-0 print:py-0 print:shadow-none">
            <CardHeader className="print:block print:break-inside-avoid print:break-after-avoid print:px-0 print:pb-3">
                <CardTitle>
                    <h3>{title}</h3>
                </CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
            </CardHeader>
            <CardContent className="grid min-w-0 gap-6 print:block print:px-0">
                {chart && <div className="min-w-0 print:mb-6">{chart}</div>}
                {table}
            </CardContent>
        </Card>
    );
}
