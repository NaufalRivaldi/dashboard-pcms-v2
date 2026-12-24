import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';

type Query = NonNullable<Parameters<typeof router.get>[1]>;

type Props = {
    query: Query;
    children: ReactNode;
    /** For fields that take more than one line. */
    buttonOnOwnLine?: boolean;
};

/** Puts the choices in the address. What was filled in stays only when the server refuses it. */
export default function FilterForm({
    query,
    children,
    buttonOnOwnLine = false,
}: Props) {
    const { t } = useTranslation();
    const { url } = usePage();
    const [isLoading, setIsLoading] = useState(false);

    const show = () =>
        router.get(url.split('?')[0], query, {
            preserveScroll: true,
            preserveState: ({ props }) =>
                Object.keys(props.filterErrors ?? {}).length > 0,
            onStart: () => setIsLoading(true),
            onFinish: () => setIsLoading(false),
        });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                show();
            }}
            className="mb-6 flex flex-col gap-4 lg:flex-row lg:flex-wrap lg:items-start print:hidden"
        >
            {children}
            <Button
                type="submit"
                disabled={isLoading}
                className={buttonOnOwnLine ? '' : 'lg:mt-5.5'}
            >
                {isLoading && <Spinner />}
                {t('Show')}
            </Button>
        </form>
    );
}
