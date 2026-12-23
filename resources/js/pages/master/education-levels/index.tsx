import { Head } from '@inertiajs/react';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import RowActions from '@/components/row-actions';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import EducationLevelFormDialog from '@/pages/master/education-levels/education-level-form-dialog';
import { destroy, index } from '@/routes/education-levels';
import type { EducationLevel, Column, Paginated, TableState } from '@/types';

type Props = {
    educationLevels: Paginated<EducationLevel>;
    table: TableState;
};

export default function EducationLevelsIndex({
    educationLevels,
    table,
}: Props) {
    const { t } = useTranslation();
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<EducationLevel>();

    const columns: Column<EducationLevel>[] = [
        {
            key: 'sort_order',
            header: translatable('Order'),
            sortable: true,
            className: 'sm:w-32',
            cell: (educationLevel) => educationLevel.sort_order,
        },
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (educationLevel) => educationLevel.name,
        },
        {
            key: 'color',
            header: translatable('Color'),
            cell: ({ color }) =>
                color ? (
                    <span className="flex items-center gap-2">
                        <span
                            className="size-4 rounded border"
                            style={{ backgroundColor: color }}
                            aria-hidden="true"
                        />
                        {color}
                    </span>
                ) : (
                    '-'
                ),
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right',
            cell: (educationLevel) => (
                <RowActions
                    name={educationLevel.name}
                    onEdit={() => openForm(educationLevel)}
                    onDelete={() => openConfirm(educationLevel)}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={t('Education levels')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Education levels')}
                    description={t('Manage the education levels of students')}
                />

                <DataTable
                    rows={educationLevels}
                    state={table}
                    columns={columns}
                    searchPlaceholder={translatable('Search name...')}
                    emptyMessage={translatable('No education levels found.')}
                    actions={
                        <CreateButton
                            label={t('New education level')}
                            onClick={() => openForm(null)}
                        />
                    }
                />
            </div>

            <EducationLevelFormDialog {...form} educationLevel={selected} />

            {selected && (
                <DeleteRecordDialog
                    {...confirm}
                    title={t('Delete education level')}
                    name={selected.name}
                    route={destroy(selected.id)}
                />
            )}
        </>
    );
}

EducationLevelsIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Education levels'),
            href: index(),
        },
    ],
};
