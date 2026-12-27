import { Head } from '@inertiajs/react';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import RowActions from '@/components/row-actions';
import StatusSwitch from '@/components/status-switch';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { statusFilter } from '@/lib/table-filters';
import BranchFormDialog from '@/pages/master/branches/branch-form-dialog';
import { destroy, index, status } from '@/routes/branches';
import type {
    Branch,
    BranchOptions,
    Column,
    Paginated,
    TableFilter,
    TableState,
} from '@/types';

type Props = {
    branches: Paginated<Branch>;
    table: TableState;
    options: BranchOptions;
};

export default function BranchesIndex({ branches, table, options }: Props) {
    const { t } = useTranslation();
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<Branch>();

    const filters: TableFilter[] = [
        {
            key: 'region_id',
            label: translatable('Region'),
            options: options.regions.map((region) => ({
                value: String(region.id),
                label: region.name,
            })),
        },
        statusFilter,
    ];

    const columns: Column<Branch>[] = [
        {
            key: 'code',
            header: translatable('Code'),
            sortable: true,
            cell: (branch) => branch.code,
        },
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (branch) => branch.name,
        },
        {
            key: 'region',
            header: translatable('Region'),
            cell: (branch) => branch.region?.name ?? '-',
        },
        {
            key: 'sub_region',
            header: translatable('Sub-region'),
            cell: (branch) => branch.sub_region?.name ?? '-',
        },
        {
            key: 'owner',
            header: translatable('Owner'),
            cell: (branch) => branch.owner?.name ?? '-',
        },
        {
            key: 'is_active',
            header: translatable('Status'),
            sortable: true,
            cell: (branch) => (
                <StatusSwitch record={branch} route={status(branch.id)} />
            ),
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right',
            cell: (branch) => (
                <RowActions
                    name={branch.name}
                    onEdit={() => openForm(branch)}
                    onDelete={() => openConfirm(branch)}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={t('Branches')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Branches')}
                    description={t('Manage the branches and their owners')}
                />

                <DataTable
                    rows={branches}
                    state={table}
                    columns={columns}
                    filters={filters}
                    searchPlaceholder={translatable('Search code or name...')}
                    emptyMessage={translatable('No branches found.')}
                    actions={
                        <CreateButton
                            label={t('New branch')}
                            onClick={() => openForm(null)}
                        />
                    }
                />
            </div>

            <BranchFormDialog {...form} branch={selected} options={options} />

            {selected && (
                <DeleteRecordDialog
                    {...confirm}
                    title={t('Delete branch')}
                    name={selected.name}
                    route={destroy(selected.id)}
                />
            )}
        </>
    );
}

BranchesIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Branches'),
            href: index(),
        },
    ],
};
