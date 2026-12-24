import { Printer } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    title: string;
    description: string;
};

export default function PrintableHeading({ title, description }: Props) {
    const { t } = useTranslation();

    return (
        <div className="flex items-start justify-between gap-4">
            <Heading title={title} description={description} />
            <Button
                type="button"
                variant="outline"
                className="print:hidden"
                onClick={() => window.print()}
            >
                <Printer />
                {t('Print')}
            </Button>
        </div>
    );
}
