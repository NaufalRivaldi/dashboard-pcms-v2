import { Head } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';

export default function RegionsIndex() {
    const { t } = useTranslation();

    return <Head title={t('Regions')} />;
}
