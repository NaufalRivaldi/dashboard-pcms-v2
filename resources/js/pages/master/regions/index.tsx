import { Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import DataTable from '@/components/data-table/data-table';
import Heading from '@/components/heading';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import RegionFormDialog from '@/pages/master/regions/region-form-dialog';
import { destroy, index } from '@/routes/regions';
import type {
    Column,
    Paginated,
    Region,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    regions: Paginated<Region>;
    table: TableState;
};

const filters: TableFilter[] = [
    {
        key: 'is_active',
        label: translatable('Status'),
        options: [
            { value: '1', label: translatable('Active') },
            { value: '0', label: translatable('Inactive') },
        ],
    },
];

export default function RegionsIndex({ regions, table }: Props) {
    const { t } = useTranslation();
    const [selected, setSelected] = useState<Region | null>(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const openForm = (region: Region | null) => {
        setSelected(region);
        setIsFormOpen(true);
    };

    const openDelete = (region: Region) => {
        setSelected(region);
        setIsDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!selected) {
            return;
        }

        router.delete(destroy.url(selected.id), {
            preserveScroll: true,
            onStart: () => setIsDeleting(true),
            onSuccess: () => setIsDeleteOpen(false),
            onFinish: () => setIsDeleting(false),
        });
    };

    const columns: Column<Region>[] = [
        {
            key: 'code',
            header: translatable('Code'),
            sortable: true,
            className: 'sm:w-32',
            cell: (region) => region.code,
        },
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (region) => region.name,
        },
        {
            key: 'is_active',
            header: translatable('Status'),
            sortable: true,
            className: 'sm:w-32',
            cell: (region) => <StatusBadge isActive={region.is_active} />,
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right sm:w-24',
            cell: (region) => (
                <>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label={t('Edit :name', { name: region.name })}
                        onClick={() => openForm(region)}
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8 text-destructive hover:text-destructive"
                        aria-label={t('Delete :name', { name: region.name })}
                        onClick={() => openDelete(region)}
                    >
                        <Trash2 />
                    </Button>
                </>
            ),
        },
    ];

    return (
        <>
            <Head title={t('Regions')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Regions')}
                    description={t('Manage the regions branches belong to')}
                />

                <DataTable
                    rows={regions}
                    state={table}
                    columns={columns}
                    filters={filters}
                    searchPlaceholder={translatable('Search code or name...')}
                    emptyMessage={translatable('No regions found.')}
                    actions={
                        <Button
                            className="w-full sm:w-auto"
                            onClick={() => openForm(null)}
                        >
                            <Plus />
                            {t('New region')}
                        </Button>
                    }
                />
            </div>

            <RegionFormDialog
                region={selected}
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
            />

            <ConfirmDialog
                open={isDeleteOpen}
                onOpenChange={setIsDeleteOpen}
                title={t('Delete region')}
                description={t(
                    'Are you sure you want to delete ":name"? This cannot be undone.',
                    { name: selected?.name ?? '' },
                )}
                confirmLabel={t('Delete')}
                onConfirm={handleDelete}
                processing={isDeleting}
            />
        </>
    );
}

RegionsIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Regions'),
            href: index(),
        },
    ],
};
